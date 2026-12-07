<?php

namespace App\Services;

use App\Enums\JenisJurnal;
use App\Enums\StatusJurnal;
use App\Exceptions\AturanBisnisException;
use App\Models\Jurnal;
use App\Models\KategoriAset;
use App\Models\Pengadaan;
use App\Models\Penghapusan;
use App\Models\Penyusutan;
use App\Models\Perbaikan;
use App\Models\SumberDana;
use App\Services\Jurnal\BarisJurnal;
use App\Support\Uang;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Pembentuk jurnal otomatis (double-entry).
 *
 * Aturan yang dijaga:
 * - wajib dipanggil di dalam DB::transaction yang sama dengan transaksi
 *   sumbernya (gagal satu, batal semua);
 * - minimal 2 baris, tiap baris berisi debit ATAU kredit, Σ debit = Σ kredit > 0;
 * - menyimpan referensi polimorfik ke transaksi sumber; satu jurnal per
 *   (sumber, jenis) — pemanggilan ulang mengembalikan jurnal yang sudah ada;
 * - akun belum diatur:
 *     · jenis Perbaikan → jurnal disimpan sebagai Draf (DITETAPKAN SEKOLAH);
 *     · jenis lain → ditolak dengan AturanBisnisException.
 */
class JournalService
{
    /** Jenis jurnal yang boleh disimpan sebagai Draf bila akun belum diatur. */
    private const BOLEH_DRAF = [JenisJurnal::Perbaikan];

    public function __construct(private readonly PenomoranService $penomoran) {}

    /* ==================================================================
     | Pembentukan
     * ================================================================== */

    /**
     * @param  array<int, BarisJurnal>  $baris
     *
     * @throws AturanBisnisException
     */
    public function bentuk(
        Model $sumber,
        JenisJurnal $jenis,
        CarbonInterface $tanggal,
        string $keterangan,
        array $baris,
        ?string $nomorSumber = null,
    ): Jurnal {
        $this->pastikanDalamTransaksi();

        $ada = Jurnal::query()
            ->where('sumber_type', $sumber->getMorphClass())
            ->where('sumber_id', $sumber->getKey())
            ->where('jenis', $jenis->value)
            ->lockForUpdate()
            ->first();

        if ($ada) {
            return $ada->load('detail');
        }

        $this->validasi($jenis, $baris);
        [$debit, $kredit] = $this->total($baris);

        $jurnal = new Jurnal([
            'nomor' => $this->penomoran->berikutnya('jurnal', $tanggal),
            'tanggal' => $tanggal->toDateString(),
            'jenis' => $jenis,
            'sumber_type' => $sumber->getMorphClass(),
            'sumber_id' => $sumber->getKey(),
            'nomor_sumber' => $nomorSumber ?? $sumber->getAttribute('nomor') ?? $sumber->getAttribute('kode'),
            'keterangan' => mb_substr($keterangan, 0, 255),
            'total_debit' => Uang::dariSen($debit),
            'total_kredit' => Uang::dariSen($kredit),
            'dibuat_oleh' => Auth::id(),
        ]);
        $jurnal->forceFill(['status' => StatusJurnal::Draf]);
        $jurnal->save();

        $this->simpanBaris($jurnal, $baris);

        if ($this->semuaAkunLengkap($baris)) {
            $jurnal->transisiKe(StatusJurnal::Diposting, ['diposting_at' => now()]);
        }

        return $jurnal->load('detail');
    }

    /**
     * Susun ulang baris jurnal Draf dari transaksi sumbernya (mis. setelah akun
     * kategori/sumber dana diatur) dan posting bila sudah lengkap.
     *
     * @return bool true bila jurnal kini berstatus Diposting
     */
    public function perbaruiDraf(Jurnal $jurnal): bool
    {
        return DB::transaction(function () use ($jurnal) {
            /** @var Jurnal $jurnal */
            $jurnal = Jurnal::query()->whereKey($jurnal->getKey())->lockForUpdate()->firstOrFail();

            if ($jurnal->status !== StatusJurnal::Draf) {
                return $jurnal->status === StatusJurnal::Diposting;
            }

            $sumber = $jurnal->sumber()->firstOrFail();
            $baris = $this->susunBaris($jurnal->jenis, $sumber);

            $this->validasi($jurnal->jenis, $baris);
            [$debit, $kredit] = $this->total($baris);

            $jurnal->detail()->delete();
            $this->simpanBaris($jurnal, $baris);

            $jurnal->forceFill([
                'total_debit' => Uang::dariSen($debit),
                'total_kredit' => Uang::dariSen($kredit),
            ])->save();

            if (! $this->semuaAkunLengkap($baris)) {
                return false;
            }

            $jurnal->transisiKe(StatusJurnal::Diposting, ['diposting_at' => now()]);

            return true;
        });
    }

    /**
     * Coba posting seluruh jurnal Draf. Dipanggil setelah akun pada kategori
     * aset atau sumber dana diubah, atau dari tombol di menu Jurnal.
     *
     * @return int jumlah jurnal yang berhasil diposting
     */
    public function postingDrafYangSiap(): int
    {
        $jumlah = 0;

        Jurnal::query()->draf()->orderBy('id')->each(function (Jurnal $jurnal) use (&$jumlah) {
            if ($this->perbaruiDraf($jurnal)) {
                $jumlah++;
            }
        });

        return $jumlah;
    }

    /* ==================================================================
     | Penyusun baris per jenis transaksi
     * ================================================================== */

    /** @return array<int, BarisJurnal> */
    public function susunBaris(JenisJurnal $jenis, Model $sumber): array
    {
        return match ($jenis) {
            JenisJurnal::Pengadaan => $this->barisPengadaan($sumber),
            JenisJurnal::Perbaikan => $this->barisPerbaikan($sumber),
            JenisJurnal::Penyusutan => $this->barisPenyusutan($sumber),
            JenisJurnal::Penghapusan => $this->barisPenghapusan($sumber),
        };
    }

    /**
     * Pengadaan Sudah dibayar: Dr Aset tetap per kategori, Kr Bank sumber dana.
     *
     * @return array<int, BarisJurnal>
     */
    public function barisPengadaan(Pengadaan $pengadaan): array
    {
        $pengadaan->loadMissing(['detail.kategori', 'sumberDana']);

        $baris = [];
        $totalSen = 0;

        foreach ($pengadaan->detail->groupBy('kategori_aset_id') as $detail) {
            /** @var KategoriAset $kategori */
            $kategori = $detail->first()->kategori;
            $sen = $detail->sum(fn ($d) => Uang::keSen($d->subtotal));
            $totalSen += $sen;

            $baris[] = BarisJurnal::debit(
                $kategori->akun_aset_id,
                $sen,
                $this->labelAkunKategori('akun_aset_id', $kategori),
                'Perolehan aset kategori '.$kategori->nama,
            );
        }

        $baris[] = BarisJurnal::kredit(
            $pengadaan->sumberDana->akun_bank_id,
            $totalSen,
            $this->labelAkunSumberDana($pengadaan->sumberDana),
            'Pembayaran dari '.$pengadaan->sumberDana->nama,
        );

        return $baris;
    }

    /**
     * Perbaikan dengan biaya > 0: Dr Beban pemeliharaan & perbaikan, Kr Kas/Bank sumber dana.
     *
     * @return array<int, BarisJurnal>
     */
    public function barisPerbaikan(Perbaikan $perbaikan): array
    {
        $perbaikan->loadMissing(['aset.kategori', 'sumberDana']);
        $kategori = $perbaikan->aset->kategori;
        $sen = Uang::keSen($perbaikan->biaya);

        return [
            BarisJurnal::debit(
                $kategori->akun_beban_pemeliharaan_id,
                $sen,
                $this->labelAkunKategori('akun_beban_pemeliharaan_id', $kategori),
                'Biaya perbaikan '.$perbaikan->aset->kode,
            ),
            BarisJurnal::kredit(
                $perbaikan->sumberDana?->akun_bank_id,
                $sen,
                $perbaikan->sumberDana
                    ? $this->labelAkunSumberDana($perbaikan->sumberDana)
                    : 'sumber dana pembayaran perbaikan (belum dipilih)',
                $perbaikan->sumberDana ? 'Dibayar dari '.$perbaikan->sumberDana->nama : null,
            ),
        ];
    }

    /**
     * Penyusutan: Dr Beban penyusutan, Kr Akumulasi penyusutan.
     *
     * @return array<int, BarisJurnal>
     */
    public function barisPenyusutan(Penyusutan $penyusutan): array
    {
        $penyusutan->loadMissing('aset.kategori');
        $kategori = $penyusutan->aset->kategori;
        $sen = Uang::keSen($penyusutan->nilai);

        return [
            BarisJurnal::debit(
                $kategori->akun_beban_penyusutan_id,
                $sen,
                $this->labelAkunKategori('akun_beban_penyusutan_id', $kategori),
                'Penyusutan '.$penyusutan->aset->kode.' periode '.$penyusutan->periode,
            ),
            BarisJurnal::kredit(
                $kategori->akun_akumulasi_id,
                $sen,
                $this->labelAkunKategori('akun_akumulasi_id', $kategori),
                'Akumulasi penyusutan '.$penyusutan->aset->kode,
            ),
        ];
    }

    /**
     * Penghapusan disetujui:
     *   Dr Akumulasi penyusutan      (akumulasi s.d. tanggal penghapusan)
     *   Dr Kerugian penghapusan aset (nilai buku)
     *   Kr Aset tetap                (nilai perolehan)
     * Baris bernilai 0 tidak dibentuk.
     *
     * @return array<int, BarisJurnal>
     */
    public function barisPenghapusan(Penghapusan $penghapusan): array
    {
        $penghapusan->loadMissing('aset.kategori');
        $kategori = $penghapusan->aset->kategori;

        $akumulasiSen = Uang::keSen($penghapusan->akumulasi_penyusutan);
        $nilaiBukuSen = Uang::keSen($penghapusan->nilai_buku);
        $perolehanSen = Uang::keSen($penghapusan->nilai_perolehan);

        $baris = [];

        if ($akumulasiSen > 0) {
            $baris[] = BarisJurnal::debit(
                $kategori->akun_akumulasi_id,
                $akumulasiSen,
                $this->labelAkunKategori('akun_akumulasi_id', $kategori),
                'Penghapusan akumulasi penyusutan '.$penghapusan->aset->kode,
            );
        }

        if ($nilaiBukuSen > 0) {
            $baris[] = BarisJurnal::debit(
                $kategori->akun_kerugian_penghapusan_id,
                $nilaiBukuSen,
                $this->labelAkunKategori('akun_kerugian_penghapusan_id', $kategori),
                'Nilai buku aset dihapus '.$penghapusan->aset->kode,
            );
        }

        $baris[] = BarisJurnal::kredit(
            $kategori->akun_aset_id,
            $perolehanSen,
            $this->labelAkunKategori('akun_aset_id', $kategori),
            'Penghapusan aset '.$penghapusan->aset->kode,
        );

        return $baris;
    }

    /* ==================================================================
     | Validasi & bantuan
     * ================================================================== */

    /**
     * @param  array<int, BarisJurnal>  $baris
     *
     * @throws AturanBisnisException
     */
    private function validasi(JenisJurnal $jenis, array $baris): void
    {
        if (count($baris) < 2) {
            throw new AturanBisnisException(
                "Jurnal {$jenis->label()} tidak dapat dibentuk karena kurang dari 2 baris. "
                .'Periksa kembali nilai transaksi; nilai 0 tidak membentuk jurnal.'
            );
        }

        foreach ($baris as $b) {
            if (($b->debitSen > 0) === ($b->kreditSen > 0)) {
                throw new AturanBisnisException(
                    "Jurnal {$jenis->label()} tidak dapat dibentuk: setiap baris harus berisi debit ATAU kredit yang lebih dari 0. "
                    .'Periksa nilai transaksi lalu ulangi.'
                );
            }
        }

        [$debit, $kredit] = $this->total($baris);

        if ($debit !== $kredit || $debit <= 0) {
            throw new AturanBisnisException(
                "Jurnal {$jenis->label()} tidak seimbang (debit ".Uang::format($debit / 100)
                .', kredit '.Uang::format($kredit / 100).'). Periksa nilai baris transaksi lalu ulangi.'
            );
        }

        if (! in_array($jenis, self::BOLEH_DRAF, true)) {
            $kurang = $this->akunKurang($baris);
            if ($kurang !== []) {
                throw new AturanBisnisException(
                    "Jurnal {$jenis->label()} tidak dapat dibentuk karena ".implode('; ', $kurang).' belum diatur. '
                    .'Atur akunnya di menu Master data (Kategori aset atau Sumber dana), lalu ulangi.'
                );
            }
        }
    }

    /**
     * @param  array<int, BarisJurnal>  $baris
     * @return array{0: int, 1: int} [total debit sen, total kredit sen]
     */
    private function total(array $baris): array
    {
        $debit = 0;
        $kredit = 0;
        foreach ($baris as $b) {
            $debit += $b->debitSen;
            $kredit += $b->kreditSen;
        }

        return [$debit, $kredit];
    }

    /** @param  array<int, BarisJurnal>  $baris */
    private function semuaAkunLengkap(array $baris): bool
    {
        return $this->akunKurang($baris) === [];
    }

    /**
     * @param  array<int, BarisJurnal>  $baris
     * @return array<int, string>
     */
    private function akunKurang(array $baris): array
    {
        return array_values(array_unique(array_map(
            fn (BarisJurnal $b) => $b->akunDibutuhkan,
            array_filter($baris, fn (BarisJurnal $b) => ! $b->akunLengkap())
        )));
    }

    /** @param  array<int, BarisJurnal>  $baris */
    private function simpanBaris(Jurnal $jurnal, array $baris): void
    {
        foreach (array_values($baris) as $urutan => $b) {
            $jurnal->detail()->create([
                'akun_id' => $b->akunId,
                'akun_yang_dibutuhkan' => $b->akunLengkap() ? null : $b->akunDibutuhkan,
                'urutan' => $urutan + 1,
                'keterangan' => $b->keterangan ? mb_substr($b->keterangan, 0, 255) : null,
                'debit' => Uang::dariSen($b->debitSen),
                'kredit' => Uang::dariSen($b->kreditSen),
            ]);
        }
    }

    private function labelAkunKategori(string $kolom, KategoriAset $kategori): string
    {
        $label = KategoriAset::KOLOM_AKUN[$kolom] ?? $kolom;

        return "{$label} pada kategori aset \"{$kategori->nama}\"";
    }

    private function labelAkunSumberDana(SumberDana $sumberDana): string
    {
        return "akun bank/kas pada sumber dana \"{$sumberDana->nama}\"";
    }

    private function pastikanDalamTransaksi(): void
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException(
                'JournalService::bentuk() wajib dipanggil di dalam DB::transaction() yang sama dengan transaksi sumbernya.'
            );
        }
    }
}
