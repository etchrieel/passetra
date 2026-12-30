<?php

namespace App\Services;

use App\Enums\AsalAset;
use App\Enums\JenisJurnal;
use App\Enums\KondisiAset;
use App\Enums\StatusPengadaan;
use App\Exceptions\AturanBisnisException;
use App\Models\Aset;
use App\Models\Jurnal;
use App\Models\Pengadaan;
use App\Models\PengadaanDetail;
use App\Models\SumberDana;
use App\Models\User;
use App\Support\Uang;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Siklus pengadaan: Draf → Diajukan → Disetujui → Barang diterima → Sudah dibayar
 * (atau Ditolak). Semua perubahan status lewat state machine model.
 */
class PengadaanService
{
    public function __construct(
        private readonly PenomoranService $penomoran,
        private readonly JournalService $jurnal,
    ) {}

    /**
     * @param  array<string, mixed>  $data  tanggal, unit_pemohon, keperluan, sumber_dana_id, nama_penyedia, catatan
     * @param  array<int, array<string, mixed>>  $baris  kategori_aset_id, ruangan_id, nama_barang, merek, spesifikasi,
     *                                                   jumlah, harga_satuan, umur_ekonomis_bulan, nilai_residu_satuan
     */
    public function buat(array $data, array $baris, User $oleh): Pengadaan
    {
        return DB::transaction(function () use ($data, $baris, $oleh) {
            $tanggal = Carbon::parse($data['tanggal']);
            $nomor = $this->penomoran->berikutnyaTanpaLoncat(
                'pengadaan',
                $tanggal,
                $this->nomorTerpakaiPeriode($tanggal),
            );
            $idBerikutnya = $this->idBerikutnyaTersedia();

            $pengadaan = new Pengadaan(array_merge($this->ambilHeader($data), [
                'nomor' => $nomor,
                'dibuat_oleh' => $oleh->id,
                'total' => 0,
            ]));
            $pengadaan->forceFill(['id' => $idBerikutnya]);
            $pengadaan->save();

            $this->simpanBaris($pengadaan, $baris);

            return $pengadaan->refresh();
        });
    }

    /** Hanya saat Draf. Baris barang diganti seluruhnya. */
    public function perbarui(Pengadaan $pengadaan, array $data, array $baris): Pengadaan
    {
        return DB::transaction(function () use ($pengadaan, $data, $baris) {
            $pengadaan = $this->kunci($pengadaan);
            $this->pastikanDraf($pengadaan, 'diubah');

            $pengadaan->fill($this->ambilHeader($data))->save();
            $pengadaan->detail()->delete();
            $this->simpanBaris($pengadaan, $baris);

            return $pengadaan->refresh();
        });
    }

    /** Boleh dihapus selama belum dikonfirmasi Kepala Sekolah (Draf atau Diajukan). */
    public function hapus(Pengadaan $pengadaan): void
    {
        DB::transaction(function () use ($pengadaan) {
            $pengadaan = $this->kunci($pengadaan);

            if (! $pengadaan->bolehDihapus()) {
                throw new AturanBisnisException(
                    "Pengadaan {$pengadaan->nomor} berstatus \"{$pengadaan->status->label()}\" sehingga tidak dapat dihapus. "
                    .'Hanya pengadaan berstatus Draf atau Diajukan (belum dikonfirmasi Kepala Sekolah) yang dapat dihapus.'
                );
            }

            $tanggal = $pengadaan->tanggal;
            $pengadaan->delete();

            $this->penomoran->selaraskan(
                'pengadaan',
                $tanggal,
                $this->nomorTerpakaiPeriode($tanggal),
            );
        });

        $this->selaraskanAutoIncrement();
    }

    /** Draf → Diajukan. Ditolak bila saldo sumber dana kurang dari total. */
    public function ajukan(Pengadaan $pengadaan): Pengadaan
    {
        return DB::transaction(function () use ($pengadaan) {
            $pengadaan = $this->kunci($pengadaan);

            if ($pengadaan->detail()->count() === 0 || Uang::keSen($pengadaan->total) <= 0) {
                throw new AturanBisnisException(
                    'Pengadaan belum memiliki baris barang bernilai. Tambahkan minimal satu barang dengan jumlah dan harga satuan, lalu ajukan kembali.',
                    'baris'
                );
            }

            $this->pastikanSaldoCukup($pengadaan);

            return $pengadaan->transisiKe(StatusPengadaan::Diajukan, ['diajukan_at' => now()]);
        });
    }

    /** Diajukan → Disetujui (Kepala Sekolah). Saldo diperiksa ulang. */
    public function setujui(Pengadaan $pengadaan, User $oleh): Pengadaan
    {
        return DB::transaction(function () use ($pengadaan, $oleh) {
            $pengadaan = $this->kunci($pengadaan);
            $this->pastikanSaldoCukup($pengadaan);

            return $pengadaan->transisiKe(StatusPengadaan::Disetujui, [
                'disetujui_at' => now(),
                'disetujui_oleh' => $oleh->id,
            ]);
        });
    }

    /** Diajukan → Ditolak (Kepala Sekolah). */
    public function tolak(Pengadaan $pengadaan, string $alasan, User $oleh): Pengadaan
    {
        return DB::transaction(function () use ($pengadaan, $alasan, $oleh) {
            $pengadaan = $this->kunci($pengadaan);

            return $pengadaan->transisiKe(StatusPengadaan::Ditolak, [
                'ditolak_at' => now(),
                'ditolak_oleh' => $oleh->id,
                'alasan_penolakan' => $alasan,
            ]);
        });
    }

    /**
     * Disetujui → Barang diterima. Setiap unit pada setiap baris menjadi satu
     * aset baru berkode otomatis.
     *
     * @return Collection<int, Aset> aset yang dibuat
     */
    public function terimaBarang(Pengadaan $pengadaan, string $tanggalDiterima, User $oleh): Collection
    {
        return DB::transaction(function () use ($pengadaan, $tanggalDiterima, $oleh) {
            $pengadaan = $this->kunci($pengadaan);
            $tanggal = Carbon::parse($tanggalDiterima);

            if ($tanggal->lt($pengadaan->tanggal)) {
                throw new AturanBisnisException(
                    'Tanggal diterima tidak boleh sebelum tanggal pengadaan ('.$pengadaan->tanggal->format('d-m-Y').'). Perbaiki tanggal diterima.',
                    'tanggal_diterima'
                );
            }

            $pengadaan->transisiKe(StatusPengadaan::BarangDiterima, [
                'tanggal_diterima' => $tanggal->toDateString(),
                'diterima_oleh' => $oleh->id,
            ]);

            $asetBaru = collect();

            foreach ($pengadaan->detail()->with('kategori')->get() as $detail) {
                $umur = $this->umurEkonomis($detail);

                for ($i = 0; $i < $detail->jumlah; $i++) {
                    $aset = new Aset([
                        'kode' => $this->penomoran->berikutnya('aset', $tanggal, ['KATEGORI' => $detail->kategori->kode]),
                        'nama' => $detail->nama_barang,
                        'kategori_aset_id' => $detail->kategori_aset_id,
                        'ruangan_id' => $detail->ruangan_id,
                        'sumber_dana_id' => $pengadaan->sumber_dana_id,
                        'pengadaan_detail_id' => $detail->id,
                        'asal' => AsalAset::Pengadaan,
                        'merek' => $detail->merek,
                        'spesifikasi' => $detail->spesifikasi,
                        'tanggal_perolehan' => $tanggal->toDateString(),
                        'nilai_perolehan' => $detail->harga_satuan,
                        'nilai_residu' => $detail->nilai_residu_satuan,
                        'umur_ekonomis_bulan' => $umur,
                        'akumulasi_penyusutan_awal' => 0,
                        'kondisi' => KondisiAset::Baik,
                        'dibuat_oleh' => $oleh->id,
                    ]);
                    $aset->save();
                    $asetBaru->push($aset);
                }
            }

            return $asetBaru;
        });
    }

    /**
     * Barang diterima → Sudah dibayar, sekaligus membentuk jurnal
     * Dr Aset tetap per kategori / Kr Bank sumber dana dalam satu transaksi.
     */
    public function bayar(Pengadaan $pengadaan, string $tanggalDibayar, ?string $nomorBukti, User $oleh): Jurnal
    {
        return DB::transaction(function () use ($pengadaan, $tanggalDibayar, $nomorBukti, $oleh) {
            $pengadaan = $this->kunci($pengadaan);
            $tanggal = Carbon::parse($tanggalDibayar);

            if ($pengadaan->tanggal_diterima && $tanggal->lt($pengadaan->tanggal_diterima)) {
                throw new AturanBisnisException(
                    'Tanggal dibayar tidak boleh sebelum tanggal barang diterima ('.$pengadaan->tanggal_diterima->format('d-m-Y').'). Perbaiki tanggal dibayar.',
                    'tanggal_dibayar'
                );
            }

            $pengadaan->transisiKe(StatusPengadaan::SudahDibayar, [
                'tanggal_dibayar' => $tanggal->toDateString(),
                'dibayar_oleh' => $oleh->id,
                'nomor_bukti_bayar' => $nomorBukti,
            ]);

            return $this->jurnal->bentuk(
                $pengadaan,
                JenisJurnal::Pengadaan,
                $tanggal,
                'Pembayaran pengadaan '.$pengadaan->nomor.' – '.$pengadaan->unit_pemohon,
                $this->jurnal->barisPengadaan($pengadaan),
            );
        });
    }

    /* ------------------------------------------------------------------ */

    private function kunci(Pengadaan $pengadaan): Pengadaan
    {
        return Pengadaan::query()->whereKey($pengadaan->getKey())->lockForUpdate()->firstOrFail();
    }

    /** @return array<int, string> */
    private function nomorTerpakaiPeriode(Carbon $tanggal): array
    {
        $reset = config('passetra.penomoran.pengadaan.reset', 'tahunan');

        return Pengadaan::query()
            ->when($reset === 'tahunan', fn ($q) => $q->whereYear('tanggal', $tanggal->year))
            ->when($reset === 'bulanan', fn ($q) => $q->whereYear('tanggal', $tanggal->year)->whereMonth('tanggal', $tanggal->month))
            ->pluck('nomor')
            ->all();
    }

    /** Cari ID positif terkecil yang belum dipakai agar penghapusan tidak melompati ID. */
    private function idBerikutnyaTersedia(): int
    {
        $terpakai = Pengadaan::query()->orderBy('id')->pluck('id')->all();
        $kandidat = 1;

        foreach ($terpakai as $id) {
            $id = (int) $id;
            if ($id < $kandidat) {
                continue;
            }
            if ($id === $kandidat) {
                $kandidat++;
            } else {
                break;
            }
        }

        return $kandidat;
    }

    private function selaraskanAutoIncrement(): void
    {
        if (DB::transactionLevel() > 0 || ! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $berikutnya = ((int) Pengadaan::query()->max('id')) + 1;
        DB::statement("ALTER TABLE pengadaan AUTO_INCREMENT = {$berikutnya}");
    }

    private function pastikanDraf(Pengadaan $pengadaan, string $aksi): void
    {
        if (! $pengadaan->bolehDiubah()) {
            throw new AturanBisnisException(
                "Pengadaan {$pengadaan->nomor} berstatus \"{$pengadaan->status->label()}\" sehingga tidak dapat {$aksi}. "
                .'Hanya pengadaan berstatus Draf yang dapat '.$aksi.'.'
            );
        }
    }

    private function pastikanSaldoCukup(Pengadaan $pengadaan): void
    {
        /** @var SumberDana $dana */
        $dana = SumberDana::query()->whereKey($pengadaan->sumber_dana_id)->lockForUpdate()->firstOrFail();

        if (! $dana->aktif) {
            throw new AturanBisnisException(
                "Sumber dana \"{$dana->nama}\" tidak aktif. Pilih sumber dana lain atau aktifkan di Master data → Sumber dana.",
                'sumber_dana_id'
            );
        }

        if (! $dana->cukupUntuk($pengadaan->total)) {
            throw new AturanBisnisException(
                "Saldo sumber dana \"{$dana->nama}\" (".Uang::format($dana->saldo).') kurang dari total pengadaan ('
                .Uang::format($pengadaan->total).'). Kurangi jumlah barang, pilih sumber dana lain, '
                .'atau perbarui saldo di Master data → Sumber dana.',
                'sumber_dana_id'
            );
        }
    }

    /** @return array<string, mixed> */
    private function ambilHeader(array $data): array
    {
        return [
            'tanggal' => $data['tanggal'],
            'unit_pemohon' => $data['unit_pemohon'],
            'keperluan' => $data['keperluan'],
            'sumber_dana_id' => $data['sumber_dana_id'],
            'nama_penyedia' => $data['nama_penyedia'] ?? null,
            'catatan' => $data['catatan'] ?? null,
        ];
    }

    /** @param  array<int, array<string, mixed>>  $baris */
    private function simpanBaris(Pengadaan $pengadaan, array $baris): void
    {
        $totalSen = 0;

        foreach (array_values($baris) as $urutan => $b) {
            $detail = new PengadaanDetail([
                'pengadaan_id' => $pengadaan->id,
                'kategori_aset_id' => $b['kategori_aset_id'],
                'ruangan_id' => $b['ruangan_id'] ?? null,
                'nama_barang' => $b['nama_barang'],
                'merek' => $b['merek'] ?? null,
                'spesifikasi' => $b['spesifikasi'] ?? null,
                'jumlah' => (int) $b['jumlah'],
                'harga_satuan' => $b['harga_satuan'],
                'umur_ekonomis_bulan' => $b['umur_ekonomis_bulan'] ?? null,
                'nilai_residu_satuan' => $b['nilai_residu_satuan'] ?? 0,
                'urutan' => $urutan + 1,
            ]);
            $detail->save();

            $totalSen += Uang::keSen($detail->subtotal);
        }

        $pengadaan->forceFill(['total' => Uang::dariSen($totalSen)])->save();
    }

    private function umurEkonomis(PengadaanDetail $detail): int
    {
        if (! $detail->kategori->disusutkan) {
            return (int) ($detail->umurEkonomisEfektif() ?? 0);
        }

        $umur = $detail->umurEkonomisEfektif();
        if (! $umur) {
            throw new AturanBisnisException(
                "Umur ekonomis untuk barang \"{$detail->nama_barang}\" belum diisi dan kategori \"{$detail->kategori->nama}\" "
                .'tidak memiliki umur ekonomis default. Isi umur ekonomis default di Master data → Kategori aset, lalu ulangi penerimaan barang.'
            );
        }

        return $umur;
    }
}
