<?php

namespace App\Console\Commands;

use App\Exceptions\AturanBisnisException;
use App\Services\PenyusutanService;
use Illuminate\Console\Command;

/**
 * Menjalankan penyusutan garis lurus tahunan. Aman dijalankan berulang:
 * periode yang sudah disusutkan tidak diproses ulang.
 *
 *   php artisan passetra:penyusutan            (tahun lalu)
 *   php artisan passetra:penyusutan 2026       (tahun tertentu)
 */
class JalankanPenyusutan extends Command
{
    protected $signature = 'passetra:penyusutan {periode? : Tahun, mis. 2026; default tahun lalu}';

    protected $description = 'Menyusutkan aset (garis lurus) untuk satu tahun dan membentuk jurnalnya';

    public function handle(PenyusutanService $service): int
    {
        $periode = $this->argument('periode') ?: PenyusutanService::tahunLalu();

        try {
            $hasil = $service->jalankan($periode);
        } catch (AturanBisnisException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info($hasil->ringkasan());

        if ($hasil->dilewati !== []) {
            $this->warn('Aset yang dilewati:');
            $this->table(['Kode', 'Nama', 'Alasan'], $hasil->dilewati);
        }

        return self::SUCCESS;
    }
}
