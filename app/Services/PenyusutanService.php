<?php

namespace App\Services;

use App\Enums\JenisJurnal;
use App\Exceptions\AturanBisnisException;
use App\Models\Aset;
use App\Models\Penyusutan;
use App\Models\User;
use App\Services\Penyusutan\HasilPenyusutan;
use App\Support\Uang;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Penyusutan garis lurus bulanan.
 *
 * - Beban per bulan = (nilai perolehan − nilai residu) / umur ekonomis (bulan).
 * - Satu aset satu periode hanya sekali (unique aset_id + periode; idempotent).
 * - Nilai buku tidak pernah turun di bawah nilai residu (bulan terakhir dibatasi sisa).
 * - Setiap baris penyusutan membentuk jurnal Dr Beban penyusutan / Kr Akumulasi
 *   dalam transaksi yang sama. Akun belum diatur → aset tersebut dilewati
 *   (transaksi aset itu dibatalkan) dan dilaporkan dengan cara memperbaikinya.
 */
class PenyusutanService
{
    public function __construct(private readonly JournalService $jurnal) {}

    /** Periode default command terjadwal: bulan sebelumnya. */
    public static function periodeBulanLalu(): string
    {
        return Carbon::now()->startOfMonth()->subMonth()->format('Y-m');
    }

    /**
     * @throws AturanBisnisException periode tidak sah
     */
    public function jalankan(string $periode, ?User $oleh = null): HasilPenyusutan
    {
        $this->validasiPeriode($periode);

        $hasil = new HasilPenyusutan($periode);
        $akhirPeriode = Carbon::createFromFormat('Y-m-d', $periode.'-01')->endOfMonth();

        Aset::query()
            ->dapatDisusutkan()
            ->whereDate('tanggal_perolehan', '<=', $akhirPeriode->toDateString())
            ->with('kategori')
            ->orderBy('id')
            ->chunkById(200, function ($daftar) use ($periode, $akhirPeriode, $oleh, $hasil) {
                foreach ($daftar as $aset) {
                    $this->prosesAset($aset, $periode, $akhirPeriode, $oleh, $hasil);
                }
            });

        return $hasil;
    }

    /**
     * Hitung (tanpa menyimpan) nilai penyusutan satu aset untuk satu periode.
     *
     * @return array{nilai_sen: int, akumulasi_sebelum_sen: int, alasan: ?string}
     */
    public function hitung(Aset $aset, string $periode): array
    {
        if ($aset->periodeMulaiPenyusutan() > $periode) {
            return ['nilai_sen' => 0, 'akumulasi_sebelum_sen' => 0, 'alasan' => 'belum masuk periode penyusutan (mulai '.$aset->periodeMulaiPenyusutan().')'];
        }

        $akumulasiSebelumSen = Uang::keSen($aset->akumulasi_penyusutan_awal)
            + Uang::keSen($aset->penyusutan()->where('periode', '<', $periode)->sum('nilai'));

        $sisaSen = Uang::keSen($aset->nilai_perolehan) - Uang::keSen($aset->nilai_residu) - $akumulasiSebelumSen;
        if ($sisaSen <= 0) {
            return ['nilai_sen' => 0, 'akumulasi_sebelum_sen' => $akumulasiSebelumSen, 'alasan' => 'sudah disusutkan penuh sampai nilai residu'];
        }

        $perBulanSen = Uang::keSen($aset->penyusutanPerBulan());

        return [
            'nilai_sen' => min($perBulanSen, $sisaSen),
            'akumulasi_sebelum_sen' => $akumulasiSebelumSen,
            'alasan' => null,
        ];
    }

    /* ------------------------------------------------------------------ */

    private function prosesAset(Aset $aset, string $periode, Carbon $akhirPeriode, ?User $oleh, HasilPenyusutan $hasil): void
    {
        if ($aset->penyusutan()->where('periode', $periode)->exists()) {
            $hasil->sudahAda++;

            return;
        }

        if ($aset->penyusutan()->where('periode', '>', $periode)->exists()) {
            $hasil->catatDilewati($aset->kode, $aset->nama, 'Sudah ada penyusutan untuk periode setelah '.$periode.'; periode lama tidak dapat disisipkan.');

            return;
        }

        $hitung = $this->hitung($aset, $periode);
        if ($hitung['nilai_sen'] <= 0) {
            // Belum waktunya atau sudah habis: bukan kesalahan, tidak dilaporkan sebagai galat.
            return;
        }

        try {
            DB::transaction(function () use ($aset, $periode, $akhirPeriode, $oleh, $hitung, $hasil) {
                Aset::query()->whereKey($aset->id)->lockForUpdate()->first();

                $sesudahSen = $hitung['akumulasi_sebelum_sen'] + $hitung['nilai_sen'];

                $penyusutan = Penyusutan::query()->firstOrCreate(
                    ['aset_id' => $aset->id, 'periode' => $periode],
                    [
                        'tanggal' => $akhirPeriode->toDateString(),
                        'nilai' => Uang::dariSen($hitung['nilai_sen']),
                        'akumulasi_sebelum' => Uang::dariSen($hitung['akumulasi_sebelum_sen']),
                        'akumulasi_sesudah' => Uang::dariSen($sesudahSen),
                        'nilai_buku_sesudah' => Uang::dariSen(Uang::keSen($aset->nilai_perolehan) - $sesudahSen),
                        'dijalankan_oleh' => $oleh?->id,
                    ]
                );

                if (! $penyusutan->wasRecentlyCreated) {
                    $hasil->sudahAda++;

                    return;
                }

                $this->jurnal->bentuk(
                    $penyusutan,
                    JenisJurnal::Penyusutan,
                    $akhirPeriode,
                    'Penyusutan '.$aset->kode.' – '.$aset->nama.' periode '.$periode,
                    $this->jurnal->barisPenyusutan($penyusutan),
                    $aset->kode.'/'.$periode,
                );

                $hasil->catatDiproses($hitung['nilai_sen']);
            });
        } catch (AturanBisnisException $e) {
            $hasil->catatDilewati($aset->kode, $aset->nama, $e->getMessage());
        } catch (UniqueConstraintViolationException) {
            // Diproses bersamaan oleh proses lain: tetap idempotent.
            $hasil->sudahAda++;
        }
    }

    private function validasiPeriode(string $periode): void
    {
        if (! Penyusutan::periodeSah($periode)) {
            throw new AturanBisnisException('Format periode harus TAHUN-BULAN, misalnya 2026-01. Perbaiki isian periode.', 'periode');
        }

        if ($periode > Carbon::now()->format('Y-m')) {
            throw new AturanBisnisException(
                'Periode '.$periode.' belum berjalan. Penyusutan hanya dapat dijalankan untuk bulan ini atau bulan sebelumnya.',
                'periode'
            );
        }
    }
}
