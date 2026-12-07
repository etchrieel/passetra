<?php

namespace App\Support;

use App\Models\User;

/**
 * Struktur menu samping (PRD + prototipe): Dasbor; Master data; Transaksi; Laporan.
 * Item hanya tampil bila pengguna memiliki izinnya. 'lencana' = jumlah tugas
 * yang menunggu pengguna ini pada modul tersebut.
 */
final class MenuSamping
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function untuk(User $user): array
    {
        $lencana = AntreanTugas::perModul($user);

        $menu = [
            ['label' => 'Dashboard', 'ikon' => 'home', 'route' => 'dasbor', 'aktif' => 'dasbor', 'izin' => 'dasbor.lihat'],
            [
                'label' => 'Master data',
                'ikon' => 'circle-stack',
                'anak' => [
                    ['label' => 'Aset', 'route' => 'master.aset.index', 'aktif' => 'master.aset.*', 'izin' => 'aset.lihat'],
                    ['label' => 'Kategori aset', 'route' => 'master.kategori-aset.index', 'aktif' => 'master.kategori-aset.*', 'izin' => 'kategori_aset.lihat'],
                    ['label' => 'Ruangan', 'route' => 'master.ruangan.index', 'aktif' => 'master.ruangan.*', 'izin' => 'ruangan.lihat'],
                    ['label' => 'Peminjam', 'route' => 'master.peminjam.index', 'aktif' => 'master.peminjam.*', 'izin' => 'peminjam.lihat'],
                    ['label' => 'Sumber dana', 'route' => 'master.sumber-dana.index', 'aktif' => 'master.sumber-dana.*', 'izin' => 'sumber_dana.lihat'],
                    ['label' => 'Akun (COA)', 'route' => 'master.akun.index', 'aktif' => 'master.akun.*', 'izin' => 'akun.lihat'],
                ],
            ],
            [
                'label' => 'Transaksi',
                'ikon' => 'arrows-right-left',
                'anak' => [
                    ['label' => 'Pengadaan', 'route' => 'transaksi.pengadaan.index', 'aktif' => 'transaksi.pengadaan.*', 'izin' => 'pengadaan.lihat', 'lencana' => $lencana['pengadaan'] ?? 0],
                    ['label' => 'Peminjaman', 'route' => 'transaksi.peminjaman.index', 'aktif' => 'transaksi.peminjaman.*', 'izin' => 'peminjaman.lihat', 'lencana' => $lencana['peminjaman'] ?? 0],
                    ['label' => 'Perbaikan', 'route' => 'transaksi.perbaikan.index', 'aktif' => 'transaksi.perbaikan.*', 'izin' => 'perbaikan.lihat', 'lencana' => $lencana['perbaikan'] ?? 0],
                    ['label' => 'Penyusutan', 'route' => 'transaksi.penyusutan.index', 'aktif' => 'transaksi.penyusutan.*', 'izin' => 'penyusutan.lihat'],
                    ['label' => 'Penghapusan', 'route' => 'transaksi.penghapusan.index', 'aktif' => 'transaksi.penghapusan.*', 'izin' => 'penghapusan.lihat', 'ai' => true, 'lencana' => $lencana['penghapusan'] ?? 0],
                ],
            ],
            [
                'label' => 'Laporan',
                'ikon' => 'chart-bar',
                'anak' => [
                    ['label' => 'Laporan keuangan aset', 'route' => 'laporan.akuntansi', 'aktif' => ['laporan.akuntansi', 'laporan.nilai-aset', 'laporan.jurnal-umum', 'laporan.penyusutan'], 'izin' => 'laporan.lihat'],
                    ['label' => 'Laporan manajemen aset', 'route' => 'laporan.manajemen-aset', 'aktif' => 'laporan.manajemen-aset', 'izin' => 'laporan.lihat'],
                    ['label' => 'Daftar jurnal', 'route' => 'jurnal.index', 'aktif' => 'jurnal.*', 'izin' => 'jurnal.lihat'],
                    ['label' => 'Log aktivitas', 'route' => 'log-aktivitas.index', 'aktif' => 'log-aktivitas.*', 'izin' => 'log_aktivitas.lihat'],
                ],
            ],
        ];

        $boleh = fn (array $item) => ! isset($item['izin']) || $user->can($item['izin']);

        $hasil = [];
        foreach ($menu as $grup) {
            if (isset($grup['anak'])) {
                $grup['anak'] = array_values(array_filter($grup['anak'], $boleh));
                if ($grup['anak'] === []) {
                    continue;
                }
            } elseif (! $boleh($grup)) {
                continue;
            }
            $hasil[] = $grup;
        }

        return $hasil;
    }
}
