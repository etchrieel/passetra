<?php

namespace App\Support;

use App\Enums\Peran;

/**
 * Matriks peran × izin. Satu-satunya sumber kebenaran untuk seeder peran
 * (spatie/laravel-permission) dan Policy di Tahap 2.
 *
 * Nama izin: "<modul>.<aksi>".
 */
final class HakAkses
{
    /** @var array<string, array<int, string>> modul => daftar aksi */
    public const IZIN = [
        'dasbor' => ['lihat'],

        // Master data
        'aset' => ['lihat', 'tambah', 'ubah', 'hapus', 'impor'],
        'kategori_aset' => ['lihat', 'tambah', 'ubah', 'hapus'],
        'ruangan' => ['lihat', 'tambah', 'ubah', 'hapus'],
        'peminjam' => ['lihat', 'tambah', 'ubah', 'hapus', 'impor'],
        'sumber_dana' => ['lihat', 'tambah', 'ubah', 'hapus'],
        'akun' => ['lihat', 'tambah', 'ubah', 'hapus'],

        // Transaksi
        'pengadaan' => ['lihat', 'tambah', 'ubah', 'hapus', 'ajukan', 'setujui', 'tolak', 'terima_barang', 'bayar'],
        'peminjaman' => ['lihat', 'tambah', 'ubah', 'hapus', 'tolak', 'serahkan', 'kembalikan'],
        'perbaikan' => ['lihat', 'tambah', 'ubah', 'hapus', 'kirim', 'selesaikan'],
        'penyusutan' => ['lihat', 'jalankan'],
        'penghapusan' => ['lihat', 'hitung_skor', 'usulkan', 'ubah', 'hapus', 'setujui', 'tolak'],
        'jurnal' => ['lihat', 'perbarui_draf'],

        // Laporan & audit
        'laporan' => ['lihat', 'cetak'],
        'log_aktivitas' => ['lihat'],
    ];

    /**
     * Izin yang khusus milik Kepala Sekolah (keputusan). Sarpras tidak
     * mendapatkannya agar pencatat ≠ pemberi persetujuan.
     */
    private const KHUSUS_KEPALA_SEKOLAH = [
        'pengadaan.setujui',
        'pengadaan.tolak',
        'penghapusan.setujui',
        'penghapusan.tolak',
        // DITETAPKAN SEKOLAH: log aktivitas hanya dibaca Kepala Sekolah sebagai pengendali
        // risiko pemisahan tugas (Sarpras mencatat sekaligus menyetujui peminjaman).
        'log_aktivitas.lihat',
    ];

    /** @return array<int, string> seluruh nama izin */
    public static function semuaIzin(): array
    {
        $hasil = [];
        foreach (self::IZIN as $modul => $aksi) {
            foreach ($aksi as $a) {
                $hasil[] = "{$modul}.{$a}";
            }
        }

        return $hasil;
    }

    /** @return array<string, array<int, string>> peran => daftar izin */
    public static function matriks(): array
    {
        $semua = self::semuaIzin();

        $sarpras = array_values(array_diff($semua, self::KHUSUS_KEPALA_SEKOLAH));

        // Kepala Sekolah: membaca semua modul + keputusan + cetak laporan.
        $kepalaSekolah = array_values(array_filter(
            $semua,
            fn (string $izin) => str_ends_with($izin, '.lihat')
                || in_array($izin, self::KHUSUS_KEPALA_SEKOLAH, true)
                || $izin === 'laporan.cetak'
        ));

        return [
            Peran::Sarpras->value => $sarpras,
            Peran::KepalaSekolah->value => $kepalaSekolah,
        ];
    }
}
