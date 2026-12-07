<?php

namespace App\Policies;

use App\Enums\StatusPerbaikan;
use App\Models\Perbaikan;
use App\Models\User;

class PerbaikanPolicy extends KebijakanDasar
{
    protected string $modul = 'perbaikan';

    public function viewAny(User $user): bool
    {
        return $this->izin($user, 'lihat');
    }

    public function view(User $user, Perbaikan $perbaikan): bool
    {
        return $this->izin($user, 'lihat');
    }

    public function create(User $user): bool
    {
        return $this->izin($user, 'tambah');
    }

    public function update(User $user, Perbaikan $perbaikan): bool
    {
        return $this->izin($user, 'ubah') && $perbaikan->status === StatusPerbaikan::Dilaporkan;
    }

    public function delete(User $user, Perbaikan $perbaikan): bool
    {
        return $this->izin($user, 'hapus') && $perbaikan->status === StatusPerbaikan::Dilaporkan;
    }

    public function kirim(User $user, Perbaikan $perbaikan): bool
    {
        return $this->izin($user, 'kirim') && $perbaikan->bolehMenjadi(StatusPerbaikan::DikirimKeTeknisi);
    }

    /** Menutup perbaikan: Selesai diperbaiki ATAU Tidak dapat diperbaiki. */
    public function selesaikan(User $user, Perbaikan $perbaikan): bool
    {
        return $this->izin($user, 'selesaikan') && $perbaikan->bolehMenjadi(StatusPerbaikan::SelesaiDiperbaiki);
    }
}
