<?php

namespace App\Policies;

use App\Models\User;

/**
 * Dasar semua Policy: pengguna harus aktif DAN memiliki izin
 * "<modul>.<aksi>" (spatie/laravel-permission). Matriks izin ada di
 * App\Support\HakAkses.
 */
abstract class KebijakanDasar
{
    /** Nama modul izin, mis. 'aset'. */
    protected string $modul;

    protected function izin(User $user, string $aksi): bool
    {
        return $user->aktif && $user->hasPermissionTo("{$this->modul}.{$aksi}");
    }
}
