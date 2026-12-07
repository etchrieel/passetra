<?php

namespace App\Policies;

use App\Models\User;

class LogAktivitasPolicy extends KebijakanDasar
{
    protected string $modul = 'log_aktivitas';

    public function viewAny(User $user): bool
    {
        return $this->izin($user, 'lihat');
    }
}
