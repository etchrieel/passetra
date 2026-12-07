<?php

namespace App\Policies;

use App\Models\User;

class PenyusutanPolicy extends KebijakanDasar
{
    protected string $modul = 'penyusutan';

    public function viewAny(User $user): bool
    {
        return $this->izin($user, 'lihat');
    }

    public function jalankan(User $user): bool
    {
        return $this->izin($user, 'jalankan');
    }
}
