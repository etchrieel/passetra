<?php

namespace Database\Seeders;

use App\Services\PenomoranService;
use Illuminate\Database\Seeder;

/**
 * Membuat baris awal tabel penomoran untuk periode berjalan (nomor_terakhir = 0).
 * Pencacah kode aset per kategori dibuat otomatis saat kategori pertama kali dipakai.
 * Idempotent: baris yang sudah ada tidak diubah.
 */
class PenomoranSeeder extends Seeder
{
    public function run(PenomoranService $penomoran): void
    {
        foreach ($penomoran->daftarJenis() as $jenis) {
            $penomoran->siapkanBaris($jenis);
        }

        $this->command?->info('Baris awal penomoran disiapkan.');
    }
}
