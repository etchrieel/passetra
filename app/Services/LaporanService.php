<?php

namespace App\Services;

use App\Enums\JenisPeminjam;
use App\Enums\StatusAset;
use App\Enums\StatusJurnal;
use App\Enums\StatusPeminjaman;
use App\Enums\StatusPengadaan;
use App\Enums\StatusPenghapusan;
use App\Enums\StatusPerbaikan;
use App\Models\Aset;
use App\Models\Jurnal;
use App\Models\KategoriAset;
use App\Models\Peminjaman;
use App\Models\Pengadaan;
use App\Models\Penghapusan;
use App\Models\Penyusutan;
use App\Models\Perbaikan;
use App\Support\Uang;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Penyusun data laporan. Seluruh nilai uang dijumlah dalam sen.
 *
 * - Laporan akuntansi hanya memakai jurnal berstatus Diposting (jurnal Draf
 *   belum lengkap akunnya sehingga tidak masuk pembukuan).
 * - Rentang periode: $dari s.d. $sampai (tanggal). Bila kosong, $dari = awal
 *   data, $sampai = hari ini.
 */
class LaporanService
{
    /**
     * Laporan nilai aset per tanggal $sampai.
     * Kolom: nilai perolehan, penyusutan dalam periode, akumulasi s.d. $sampai, nilai buku.
     * Aset yang sudah dihapus (disetujui) pada/sebelum $sampai tidak ditampilkan.
     *
     * @return array{kelompok: Collection, total: array<string, string>, jumlah: int}
     */
    public function nilaiAset(?string $dari, ?string $sampai, ?int $kategoriId = null): array
    {
        $sampai = $sampai ?? Carbon::today()->toDateString();
        $tanggalDari = $dari ? Carbon::parse($dari)->toDateString() : '0001-01-01';

        $dihapus = Penghapusan::query()
            ->where('status', StatusPenghapusan::Disetujui->value)
            ->whereDate('tanggal_penghapusan', '<=', $sampai)
            ->pluck('aset_id');

        $aset = Aset::query()
            ->with(['kategori', 'ruangan'])
            ->whereDate('tanggal_perolehan', '<=', $sampai)
            ->whereNotIn('id', $dihapus)
            ->when($kategoriId, fn ($q) => $q->where('kategori_aset_id', $kategoriId))
            ->withSum(['penyusutan as susut_sd' => fn ($q) => $q->whereDate('tanggal', '<=', $sampai)], 'nilai')
            ->withSum(['penyusutan as susut_periode' => fn ($q) => $q->antaraTanggal($tanggalDari, $sampai)], 'nilai')
            ->orderBy('kode')
            ->get();

        $baris = $aset->map(function (Aset $a) {
            $perolehan = Uang::keSen($a->nilai_perolehan);
            $akumulasi = Uang::keSen($a->akumulasi_penyusutan_awal) + Uang::keSen($a->susut_sd);

            return [
                'kode' => $a->kode,
                'nama' => $a->nama,
                'kategori' => $a->kategori->nama,
                'ruangan' => $a->ruangan?->nama,
                'tanggal_perolehan' => $a->tanggal_perolehan->format('d-m-Y'),
                'kondisi' => $a->kondisi->label(),
                'status' => $a->status->label(),
                'perolehan_sen' => $perolehan,
                'susut_periode_sen' => Uang::keSen($a->susut_periode),
                'akumulasi_sen' => $akumulasi,
                'buku_sen' => $perolehan - $akumulasi,
            ];
        });

        $kelompok = $baris->groupBy('kategori')->sortKeys()->map(fn (Collection $b) => [
            'baris' => $b->values(),
            'subtotal' => $this->jumlahKolom($b),
        ]);

        return [
            'kelompok' => $kelompok,
            'total' => $this->jumlahKolom($baris),
            'jumlah' => $baris->count(),
        ];
    }

    /**
     * Jurnal umum (hanya Diposting) dalam rentang tanggal.
     *
     * @return array{jurnal: Collection, total_debit: string, total_kredit: string, jumlah_draf: int}
     */
    public function jurnalUmum(?string $dari, ?string $sampai, ?string $jenis = null): array
    {
        $jurnal = Jurnal::query()
            ->with('detail.akun')
            ->diposting()
            ->periode($dari, $sampai)
            ->jenis($jenis)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $debit = 0;
        $kredit = 0;
        foreach ($jurnal as $j) {
            foreach ($j->detail as $d) {
                $debit += Uang::keSen($d->debit);
                $kredit += Uang::keSen($d->kredit);
            }
        }

        return [
            'jurnal' => $jurnal,
            'total_debit' => Uang::dariSen($debit),
            'total_kredit' => Uang::dariSen($kredit),
            'jumlah_draf' => Jurnal::query()->draf()->periode($dari, $sampai)->count(),
        ];
    }

    /**
     * Penyusutan yang dicatat dalam rentang tanggal $dari s.d. $sampai (penyusutan tahunan
     * dicatat per 31 Desember), dikelompokkan per kategori.
     *
     * @return array{kelompok: Collection, rekap_periode: Collection, total: string, jumlah: int}
     */
    public function penyusutan(?string $dari, ?string $sampai, ?int $kategoriId = null): array
    {
        $tanggalSampai = $sampai ?? Carbon::today()->toDateString();

        $data = Penyusutan::query()
            ->with('aset.kategori')
            ->whereHas('jurnal', fn ($q) => $q->where('status', StatusJurnal::Diposting->value))
            ->antaraTanggal($dari, $tanggalSampai)
            ->when($kategoriId, fn ($q) => $q->whereHas('aset', fn ($a) => $a->where('kategori_aset_id', $kategoriId)))
            ->orderBy('periode')
            ->get();

        // Satu baris per aset per tahun; baris bulanan lama (YYYY-MM) digabung ke tahunnya.
        $baris = $data->sortBy([['tanggal', 'asc'], ['id', 'asc']])
            ->groupBy(fn (Penyusutan $p) => $p->aset_id.'|'.substr($p->periode, 0, 4))
            ->map(function (Collection $kelompok) {
                $akhir = $kelompok->last();

                return [
                    'periode' => substr($akhir->periode, 0, 4),
                    'kode' => $akhir->aset->kode,
                    'nama' => $akhir->aset->nama,
                    'kategori' => $akhir->aset->kategori->nama,
                    'nilai_sen' => $kelompok->sum(fn (Penyusutan $p) => Uang::keSen($p->nilai)),
                    'akumulasi_sen' => Uang::keSen($akhir->akumulasi_sesudah),
                    'buku_sen' => Uang::keSen($akhir->nilai_buku_sesudah),
                ];
            })->values();

        $kelompok = $baris->groupBy('kategori')->sortKeys()->map(fn (Collection $b) => [
            'baris' => $b->sortBy([['kode', 'asc'], ['periode', 'asc']])->values(),
            'subtotal_sen' => $b->sum('nilai_sen'),
        ]);

        $rekapPeriode = $baris->groupBy('periode')->sortKeys()->map(fn (Collection $b) => [
            'jumlah_aset' => $b->count(),
            'nilai_sen' => $b->sum('nilai_sen'),
        ]);

        return [
            'kelompok' => $kelompok,
            'rekap_periode' => $rekapPeriode,
            'total' => Uang::dariSen($baris->sum('nilai_sen')),
            'jumlah' => $baris->count(),
        ];
    }

    /**
     * Laporan manajemen aset (dokumen resmi): ringkasan aset, pengadaan,
     * peminjaman (rekap per jenis peminjam), perbaikan, penghapusan.
     *
     * @return array<string, mixed>
     */
    public function manajemenAset(?string $dari, ?string $sampai): array
    {
        $sampai = $sampai ?? Carbon::today()->toDateString();

        // --- Aset (posisi per $sampai) ---
        $aset = Aset::query()->with('kategori')->whereDate('tanggal_perolehan', '<=', $sampai)->get();
        $perStatus = collect(StatusAset::cases())->mapWithKeys(fn ($s) => [$s->label() => $aset->where('status', $s)->count()]);
        $perKondisi = $aset->where('status', '!=', StatusAset::Dihapus)->groupBy(fn ($a) => $a->kondisi->label())->map->count();

        $perKategori = KategoriAset::query()->orderBy('nama')->get()->map(function (KategoriAset $k) use ($aset) {
            $milik = $aset->where('kategori_aset_id', $k->id)->where('status', '!=', StatusAset::Dihapus);

            return [
                'kategori' => $k->nama,
                'jumlah' => $milik->count(),
                'perolehan_sen' => $milik->sum(fn ($a) => Uang::keSen($a->nilai_perolehan)),
            ];
        })->filter(fn ($r) => $r['jumlah'] > 0)->values();

        // --- Pengadaan dalam periode ---
        $pengadaan = Pengadaan::query()->periode($dari, $sampai)->get();
        $pengadaanPerStatus = collect(StatusPengadaan::cases())->map(fn ($s) => [
            'status' => $s->label(),
            'jumlah' => $pengadaan->where('status', $s)->count(),
            'nilai_sen' => $pengadaan->where('status', $s)->sum(fn ($p) => Uang::keSen($p->total)),
        ])->filter(fn ($r) => $r['jumlah'] > 0)->values();

        // --- Peminjaman dalam periode, rekap per jenis peminjam ---
        $peminjaman = Peminjaman::query()->with('peminjam')->withCount('detail')->periode($dari, $sampai)->get();
        $rekapPeminjaman = collect(JenisPeminjam::cases())->map(function (JenisPeminjam $j) use ($peminjaman) {
            $milik = $peminjaman->filter(fn ($p) => $p->peminjam->jenis === $j);

            return [
                'jenis' => $j->label(),
                'transaksi' => $milik->count(),
                'aset' => $milik->sum('detail_count'),
                'peminjam' => $milik->pluck('peminjam_id')->unique()->count(),
                'dikembalikan' => $milik->where('status', StatusPeminjaman::SudahDikembalikan)->count(),
                'dipinjam' => $milik->filter(fn ($p) => $p->status === StatusPeminjaman::Dipinjam && ! $p->sedangTerlambat())->count(),
                'terlambat' => $milik->filter->sedangTerlambat()->count(),
                'ditolak' => $milik->where('status', StatusPeminjaman::Ditolak)->count(),
            ];
        });

        $terlambat = Peminjaman::query()->with(['peminjam', 'aset'])->terlambat()->orderBy('tanggal_jatuh_tempo')->get();

        // --- Perbaikan & penghapusan dalam periode ---
        $perbaikan = Perbaikan::query()->periode($dari, $sampai)->get();
        $penghapusan = Penghapusan::query()->with('aset')->periode($dari, $sampai)->get();

        return [
            'aset' => [
                'jumlah' => $aset->where('status', '!=', StatusAset::Dihapus)->count(),
                'per_status' => $perStatus,
                'per_kondisi' => $perKondisi,
                'per_kategori' => $perKategori,
                'total_perolehan_sen' => $perKategori->sum('perolehan_sen'),
            ],
            'pengadaan' => [
                'per_status' => $pengadaanPerStatus,
                'jumlah' => $pengadaan->count(),
                'dibayar_sen' => $pengadaan->where('status', StatusPengadaan::SudahDibayar)->sum(fn ($p) => Uang::keSen($p->total)),
            ],
            'peminjaman' => [
                'rekap' => $rekapPeminjaman,
                'jumlah' => $peminjaman->count(),
                'terlambat' => $terlambat,
            ],
            'perbaikan' => [
                'jumlah' => $perbaikan->count(),
                'per_status' => collect(StatusPerbaikan::cases())->mapWithKeys(fn ($s) => [$s->label() => $perbaikan->where('status', $s)->count()]),
                'biaya_sen' => $perbaikan->sum(fn ($p) => Uang::keSen($p->biaya)),
            ],
            'penghapusan' => [
                'daftar' => $penghapusan,
                'per_status' => collect(StatusPenghapusan::cases())->mapWithKeys(fn ($s) => [$s->label() => $penghapusan->where('status', $s)->count()]),
                'nilai_buku_sen' => $penghapusan->where('status', StatusPenghapusan::Disetujui)->sum(fn ($p) => Uang::keSen($p->nilai_buku)),
            ],
        ];
    }

    /** @return array<string, string> */
    private function jumlahKolom(Collection $baris): array
    {
        return [
            'perolehan' => Uang::dariSen($baris->sum('perolehan_sen')),
            'susut_periode' => Uang::dariSen($baris->sum('susut_periode_sen')),
            'akumulasi' => Uang::dariSen($baris->sum('akumulasi_sen')),
            'buku' => Uang::dariSen($baris->sum('buku_sen')),
        ];
    }
}
