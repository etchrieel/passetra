<?php

namespace Database\Seeders;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Membuat satu akun sarpras dan satu akun kepala_sekolah.
 *
 * Nama, username, dan kata sandi dibaca dari .env melalui
 * config('passetra.akun_awal') — TIDAK ditulis di kode. Akun dibuat dengan
 * wajib_ganti_password = true sehingga kata sandi wajib diganti saat login
 * pertama. Bila akun dengan username yang sama sudah ada, kata sandinya
 * TIDAK ditimpa (aman dijalankan ulang).
 */
class AkunPenggunaAwalSeeder extends Seeder
{
    public function run(): void
    {
        $konfigurasi = config('passetra.akun_awal');
        $panjangMinimal = (int) $konfigurasi['panjang_password_minimal'];

        $daftar = [
            Peran::Sarpras->value => ['env' => 'PASSETRA_SARPRAS', 'data' => $konfigurasi['sarpras']],
            Peran::KepalaSekolah->value => ['env' => 'PASSETRA_KEPSEK', 'data' => $konfigurasi['kepala_sekolah']],
        ];

        foreach ($daftar as $peran => $item) {
            $data = $item['data'];
            $awalan = $item['env'];

            foreach (['nama' => 'NAMA', 'username' => 'USERNAME', 'password' => 'PASSWORD'] as $kunci => $akhiran) {
                if (blank($data[$kunci] ?? null)) {
                    throw new RuntimeException(
                        "{$awalan}_{$akhiran} di berkas .env masih kosong. Isi nilainya, jalankan "
                        .'`php artisan config:clear`, lalu ulangi `php artisan db:seed`.'
                    );
                }
            }

            if (mb_strlen((string) $data['password']) < $panjangMinimal) {
                throw new RuntimeException(
                    "{$awalan}_PASSWORD terlalu pendek. Gunakan minimal {$panjangMinimal} karakter, lalu ulangi `php artisan db:seed`."
                );
            }

            $user = User::query()->firstOrCreate(
                ['username' => $data['username']],
                [
                    'name' => $data['nama'],
                    'password' => $data['password'],
                    'wajib_ganti_password' => true,
                    'aktif' => true,
                ]
            );

            $user->syncRoles([$peran]);

            $this->command?->info(
                ($user->wasRecentlyCreated ? 'Akun dibuat' : 'Akun sudah ada (sandi tidak diubah)')
                .": {$user->username} ({$peran})"
            );
        }

        $this->command?->warn(
            'Kosongkan kembali PASSETRA_*_PASSWORD di .env, lalu jalankan `php artisan config:clear`.'
        );
    }
}
