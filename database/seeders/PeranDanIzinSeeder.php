<?php

namespace Database\Seeders;

use App\Support\HakAkses;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Membuat peran sarpras & kepala_sekolah beserta izinnya dari App\Support\HakAkses.
 * Idempotent: menjalankan ulang menyelaraskan izin tanpa membuat duplikat.
 */
class PeranDanIzinSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (HakAkses::semuaIzin() as $izin) {
            Permission::findOrCreate($izin, 'web');
        }

        foreach (HakAkses::matriks() as $peran => $daftarIzin) {
            Role::findOrCreate($peran, 'web')->syncPermissions($daftarIzin);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command?->info('Peran & izin diselaraskan: '.count(HakAkses::semuaIzin()).' izin.');
    }
}
