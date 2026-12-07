<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeder PRODUKSI (dipakai di sekolah).
 *
 * HANYA berisi data sistem:
 *   1. peran & izin (spatie/laravel-permission),
 *   2. satu akun sarpras + satu akun kepala_sekolah (nama & sandi dari .env),
 *   3. baris awal tabel penomoran.
 *
 * TIDAK berisi aset, peminjam, akun COA, saldo, maupun transaksi. Semua data
 * sekolah diisi Sarpras melalui aplikasi atau impor setelah sistem terpasang.
 *
 * Aman dijalankan berulang (idempotent).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PeranDanIzinSeeder::class,
            AkunPenggunaAwalSeeder::class,
            PenomoranSeeder::class,
        ]);
    }
}
