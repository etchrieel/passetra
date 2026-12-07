<?php

namespace App\Policies;

use App\Enums\StatusPenghapusan;
use App\Models\Penghapusan;
use App\Models\User;

class PenghapusanPolicy extends KebijakanDasar
{
    protected string $modul = 'penghapusan';

    public function viewAny(User $user): bool
    {
        return $this->izin($user, 'lihat');
    }

    public function view(User $user, Penghapusan $penghapusan): bool
    {
        return $this->izin($user, 'lihat');
    }

    /** Menghitung skor rekomendasi (penilai berbobot). */
    public function hitungSkor(User $user): bool
    {
        return $this->izin($user, 'hitung_skor');
    }

    public function create(User $user): bool
    {
        return $this->izin($user, 'usulkan');
    }

    public function update(User $user, Penghapusan $penghapusan): bool
    {
        return $this->izin($user, 'ubah') && $penghapusan->status === StatusPenghapusan::Diusulkan;
    }

    public function delete(User $user, Penghapusan $penghapusan): bool
    {
        return $this->izin($user, 'hapus') && $penghapusan->status === StatusPenghapusan::Diusulkan;
    }

    public function setujui(User $user, Penghapusan $penghapusan): bool
    {
        return $this->izin($user, 'setujui') && $penghapusan->bolehMenjadi(StatusPenghapusan::Disetujui);
    }

    public function tolak(User $user, Penghapusan $penghapusan): bool
    {
        return $this->izin($user, 'tolak') && $penghapusan->bolehMenjadi(StatusPenghapusan::Ditolak);
    }
}
