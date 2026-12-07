<?php

namespace App\Policies;

use App\Enums\StatusJurnal;
use App\Models\Jurnal;
use App\Models\User;

/**
 * Jurnal hanya dibentuk otomatis; tidak ada tambah/ubah/hapus manual.
 */
class JurnalPolicy extends KebijakanDasar
{
    protected string $modul = 'jurnal';

    public function viewAny(User $user): bool
    {
        return $this->izin($user, 'lihat');
    }

    public function view(User $user, Jurnal $jurnal): bool
    {
        return $this->izin($user, 'lihat');
    }

    /** Menyusun ulang & memposting jurnal Draf setelah akun diatur. */
    public function perbaruiDraf(User $user, ?Jurnal $jurnal = null): bool
    {
        return $this->izin($user, 'perbarui_draf')
            && ($jurnal === null || $jurnal->status === StatusJurnal::Draf);
    }
}
