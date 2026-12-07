<?php

namespace App\Policies;

use App\Models\User;

class PeminjamPolicy extends KebijakanMasterData
{
    protected string $modul = 'peminjam';

    public function impor(User $user): bool
    {
        return $this->izin($user, 'impor');
    }
}
