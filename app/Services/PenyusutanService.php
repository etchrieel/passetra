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
 * Penyusutan garis lurus TAHUNAN (DITETAPKAN SEKOLAH: diproses setahun sekali).
 *
 * - Periode = tahun (mis. "2026"), dicatat per 31 Desember tahun tersebut.
 * - Beban per tahun = (nilai perolehan − nilai residu) ÷ umur ekonomis (tahun).
 * - DITETAPKAN SEKOLAH: tahun perolehan tidak disusutkan; penuh mulai tahun
 *   berikutnya (aset lama: tahun setelah tanggal saldo awal).
 * - Penyusutan bulanan lama (periode YYYY-MM, sebelum aturan tahunan) pada
 *   tahun yang sama ikut dikurangkan agar tidak dihitung dua kali.
 * - Satu aset satu tahun hanya sekali (unique aset_id + periode; idempotent).
 * - Nilai buku tidak pernah turun di bawah nilai residu (dibatasi sisa).
 * - Setiap baris membentuk jurnal Dr Beban penyusutan / Kr Akumulasi dalam
 *   transaksi yang sama. Akun belum diatur → aset itu dilewati dan dilaporkan.
 * - Tahun berjalan baru boleh diproses mulai bulan Desember (tutup buku).
 */
class PenyusutanService
{
    public function __construct(private readonly JournalService $jurnal) {}

    /** Tahun yang sudah selesai terakhir (dipakai command terjadwal 1 Januari). */
    public static function tahunLalu(): string
    {
        return (string) (Carbon::now()->year - 1);
    }

    /** Tahun terakhir yang boleh diproses: tahun ini bila sudah Desember, selain itu tahun lalu. */
    public static function tahunTerakhirBolehDiproses(): string
    {
        $sekarang = Carbon::now();

        return (string) ($sekarang->month === 12 ? $sekarang->year : $sekarang->year - 1);
    }

    /**
     * @throws AturanBisnisException periode tidak sah
     */
    public function jalankan(string $tahun, ?User $oleh = null): HasilPenyusutan
    {
        $this->validasiTahun($tahun);

        $hasil = new HasilPenyusutan($tahun);
        $akhirTahun = Carbon::create((int) $tahun, 12, 31)->startOfDay();

        Aset::query()
            ->dapatDisusutkan()
            ->whereDate('tanggal_perolehan', '<=', $akhirTahun->toDateString())
            ->with('kategori')
            ->orderBy('id')
            ->chunkById(200, function ($daftar) use ($tahun, $akhirTahun, $oleh, $hasil) {
                foreach ($daftar as $aset) {
                    $this->prosesAset($aset, $tahun, $akhirTahun, $oleh, $hasil);
                }
            });

        return $hasil;
    }

    /**
     * Hitung (tanpa menyimpan) nilai penyusutan satu aset untuk satu tahun.
     * Beban = (perolehan − residu) ÷ umur (tahun), dikurangi yang sudah dijurnal
     * per bulan pada tahun itu (data lama), dan dibatasi sisa sampai nilai residu.
     *
     * @return array{nilai_sen: int, akumulasi_sebelum_sen: int, alasan: ?string}
     */
    public function hitung(Aset $aset, string $tahun): array
    {
        if ($tahun < $aset->tahunMulaiPenyusutan()) {
            return ['nilai_sen' => 0, 'akumulasi_sebelum_sen' => 0, 'alasan' => 'belum masuk tahun penyusutan (mulai '.$aset->tahunMulaiPenyusutan().')'];
        }

        $akumulasiSebelumSen = Uang::keSen($aset->akumulasi_penyusutan_awal)
            + Uang::keSen($aset->penyusutan()->whereDate('tanggal', '<=', $tahun.'-12-31')->sum('nilai'));

        $sisaSen = Uang::keSen($aset->nilai_perolehan) - Uang::keSen($aset->nilai_residu) - $akumulasiSebelumSen;
        if ($sisaSen <= 0) {
            return ['nilai_sen' => 0, 'akumulasi_sebelum_sen' => $akumulasiSebelumSen, 'alasan' => 'sudah disusutkan penuh sampai nilai residu'];
        }

        $sudahTahunIniSen = Uang::keSen($aset->penyusutan()->tahun($tahun)->sum('nilai'));
        $bebanSen = max(0, Uang::keSen($aset->penyusutanPerTahun()) - $sudahTahunIniSen);

        return [
            'nilai_sen' => min($bebanSen, $sisaSen),
            'akumulasi_sebelum_sen' => $akumulasiSebelumSen,
            'alasan' => null,
        ];
    }

    /* ------------------------------------------------------------------ */

    private function prosesAset(Aset $aset, string $tahun, Carbon $akhirTahun, ?User $oleh, HasilPenyusutan $hasil): void
    {
        if ($aset->penyusutan()->where('periode', $tahun)->exists()) {
            $hasil->sudahAda++;

            return;
        }

        if ($aset->penyusutan()->whereDate('tanggal', '>', $akhirTahun->toDateString())->exists()) {
            $hasil->catatDilewati($aset->kode, $aset->nama, 'Sudah ada penyusutan untuk periode setelah tahun '.$tahun.'; tahun lama tidak dapat disisipkan.');

            return;
        }

        $hitung = $this->hitung($aset, $tahun);
        if ($hitung['nilai_sen'] <= 0) {
            // Belum waktunya atau sudah habis: bukan kesalahan, tidak dilaporkan sebagai galat.
            return;
        }

        try {
            DB::transaction(function () use ($aset, $tahun, $akhirTahun, $oleh, $hitung, $hasil) {
                Aset::query()->whereKey($aset->id)->lockForUpdate()->first();

                $sesudahSen = $hitung['akumulasi_sebelum_sen'] + $hitung['nilai_sen'];

                $penyusutan = Penyusutan::query()->firstOrCreate(
                    ['aset_id' => $aset->id, 'periode' => $tahun],
                    [
                        'tanggal' => $akhirTahun->toDateString(),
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
                    $akhirTahun,
                    'Penyusutan '.$aset->kode.' – '.$aset->nama.' tahun '.$tahun,
                    $this->jurnal->barisPenyusutan($penyusutan),
                    $aset->kode.'/'.$tahun,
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

    private function validasiTahun(string $tahun): void
    {
        if (! Penyusutan::periodeSah($tahun)) {
            throw new AturanBisnisException('Periode penyusutan berupa tahun 4 angka, misalnya 2026. Perbaiki isian tahun.', 'periode');
        }

        if ($tahun > self::tahunTerakhirBolehDiproses()) {
            throw new AturanBisnisException(
                (int) $tahun === Carbon::now()->year
                    ? 'Tahun '.$tahun.' belum selesai. Penyusutan tahun berjalan baru dapat dijalankan mulai bulan Desember.'
                    : 'Tahun '.$tahun.' belum berjalan. Pilih tahun '.self::tahunTerakhirBolehDiproses().' atau sebelumnya.',
                'periode'
            );
        }
    }
}
