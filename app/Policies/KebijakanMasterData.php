<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Kebijakan standar master data: lihat / tambah / ubah / hapus.
 */
abstract class KebijakanMasterData extends KebijakanDasar
{
    public function viewAny(User $user): bool
    {
        return $this->izin($user, 'lihat');
    }

    public function view(User $user, Model $model): bool
    {
        return $this->izin($user, 'lihat');
    }

    public function create(User $user): bool
    {
        return $this->izin($user, 'tambah');
    }

    public function update(User $user, Model $model): bool
    {
        return $this->izin($user, 'ubah');
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->izin($user, 'hapus');
    }
}
