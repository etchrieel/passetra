<?php

namespace App\Policies;

use App\Enums\StatusAset;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AsetPolicy extends KebijakanMasterData
{
    protected string $modul = 'aset';

    /** Aset yang sudah dihapus tidak dapat diubah lagi. */
    public function update(User $user, Model $aset): bool
    {
        return parent::update($user, $aset) && $aset->status !== StatusAset::Dihapus;
    }

    public function impor(User $user): bool
    {
        return $this->izin($user, 'impor');
    }
}
