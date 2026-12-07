<?php

namespace App\Support;

use App\Enums\HasilRekomendasi;
use App\Enums\StatusAset;
use App\Enums\StatusPeminjaman;
use App\Enums\StatusPengadaan;
use App\Models\Aset;
use App\Models\Peminjaman;
use App\Models\Pengadaan;
use App\Models\Penghapusan;
use App\Models\Perbaikan;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Antrean "Perlu tindakan" sesuai peran pengguna. Dipakai dasbor, lencana
 * menu samping, dan lonceng notifikasi. Hasil di-cache per request (atribut request).
 */
final class AntreanTugas
{
    /**
     * @return array<int, array{kunci: string, modul: string, label: string, keterangan: string, jumlah: int, url: string, ikon: string, nada: string, tombol: string, mendesak: bool}>
     */
    public static function untuk(User $user): array
    {
        $kunciCache = "antrean_tugas_{$user->id}";
        if (request()->attributes->has($kunciCache)) {
            return request()->attributes->get($kunciCache);
        }

        $tugas = [];

        if ($user->can('peminjaman.serahkan')) {
            $q = Peminjaman::query()->whereIn('status', [StatusPeminjaman::Diajukan->value, StatusPeminjaman::Disetujui->value])->latest('id');
            $tugas[] = self::baris('peminjaman_diajukan', 'peminjaman', 'peminjaman menunggu aset diserahkan', $q->count(),
                self::contoh($q->limit(2)->pluck('nomor')->all()),
                route('transaksi.peminjaman.index', ['status' => 'diajukan']), 'hand-raised', 'peringatan', 'Serahkan', true);
        }

        if ($user->can('peminjaman.kembalikan')) {
            $q = Peminjaman::query()->with('peminjam')->terlambat()->orderBy('tanggal_jatuh_tempo');
            $pertama = (clone $q)->first();
            $tugas[] = self::baris('peminjaman_terlambat', 'peminjaman', 'peminjaman terlambat dikembalikan', $q->count(),
                $pertama ? $pertama->nomor.' · '.$pertama->peminjam->nama.' · lewat '.$pertama->hariTerlambat().' hari' : '',
                route('transaksi.peminjaman.index', ['status' => 'terlambat']), 'exclamation-triangle', 'bahaya', 'Tagih', true);
        }

        if ($user->can('pengadaan.setujui')) {
            $q = Pengadaan::query()->status(StatusPengadaan::Diajukan);
            $tugas[] = self::baris('pengadaan_diajukan', 'pengadaan', 'pengadaan menunggu persetujuan', $q->count(),
                self::contoh($q->limit(2)->pluck('nomor')->all()),
                route('transaksi.pengadaan.index', ['status' => 'diajukan']), 'shopping-cart', 'informasi', 'Periksa', true);
        }

        if ($user->can('pengadaan.terima_barang') || $user->can('pengadaan.bayar')) {
            $q = Pengadaan::query()->whereIn('status', [StatusPengadaan::Disetujui->value, StatusPengadaan::BarangDiterima->value]);
            $tugas[] = self::baris('pengadaan_proses', 'pengadaan', 'pengadaan menunggu diproses', $q->count(),
                'Penerimaan barang atau pembayaran',
                route('transaksi.pengadaan.index'), 'shopping-cart', 'informasi', 'Buka', false);
        }

        if ($user->can('perbaikan.selesaikan')) {
            $batas = Carbon::today()->subDays(14)->toDateString();
            $q = Perbaikan::query()->with('aset')->berjalan();
            $lama = (clone $q)->whereDate('tanggal_lapor', '<=', $batas)->count();
            $tugas[] = self::baris('perbaikan_berjalan', 'perbaikan', 'perbaikan belum selesai', $q->count(),
                $lama > 0 ? "{$lama} di antaranya lebih dari 14 hari" : self::contoh((clone $q)->limit(2)->get()->map(fn ($p) => $p->aset->nama)->all()),
                route('transaksi.perbaikan.index'), 'wrench-screwdriver', 'peringatan', 'Lihat', $lama > 0);
        }

        if ($user->can('penghapusan.setujui')) {
            $q = Penghapusan::query()->menungguPersetujuan();
            $tugas[] = self::baris('penghapusan_diusulkan', 'penghapusan', 'usulan penghapusan menunggu keputusan', $q->count(),
                self::contoh($q->limit(2)->pluck('nomor')->all()),
                route('transaksi.penghapusan.index', ['status' => 'diusulkan']), 'archive-box-x-mark', 'peringatan', 'Tinjau', true);
        } elseif ($user->can('penghapusan.usulkan')) {
            $jumlah = Aset::query()
                ->whereIn('status', [StatusAset::Tersedia->value, StatusAset::RusakBerat->value])
                ->whereHas('rekomendasiTerakhir', fn ($r) => $r->where('hasil', HasilRekomendasi::DisarankanDihapus->value))
                ->whereDoesntHave('penghapusan', fn ($p) => $p->menungguPersetujuan())
                ->count();
            $tugas[] = self::baris('rekomendasi', 'penghapusan', 'aset direkomendasikan dihapus', $jumlah,
                'Skor AI ≥ '.config('passetra.penilaian_penghapusan.ambang.disarankan_dihapus'),
                route('transaksi.penghapusan.rekomendasi', ['hasil' => 'disarankan_dihapus']), 'sparkles', 'peringatan', 'Tinjau', false);
        }

        $hasil = array_values(array_filter($tugas, fn ($t) => $t['jumlah'] > 0));
        request()->attributes->set($kunciCache, $hasil);

        return $hasil;
    }

    /** @return array<string, int> jumlah tugas per modul (untuk lencana menu) */
    public static function perModul(User $user): array
    {
        $hasil = [];
        foreach (self::untuk($user) as $t) {
            $hasil[$t['modul']] = ($hasil[$t['modul']] ?? 0) + $t['jumlah'];
        }

        return $hasil;
    }

    public static function total(User $user): int
    {
        return array_sum(array_column(self::untuk($user), 'jumlah'));
    }

    private static function baris(string $kunci, string $modul, string $label, int $jumlah, string $keterangan, string $url, string $ikon, string $nada, string $tombol, bool $mendesak): array
    {
        return compact('kunci', 'modul', 'label', 'keterangan', 'jumlah', 'url', 'ikon', 'nada', 'tombol', 'mendesak');
    }

    /** @param  array<int, string>  $daftar */
    private static function contoh(array $daftar): string
    {
        return implode(' · ', array_filter($daftar));
    }
}
