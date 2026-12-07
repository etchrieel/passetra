<?php

namespace App\Policies;

use App\Enums\StatusPeminjaman;
use App\Models\Peminjaman;
use App\Models\User;

class PeminjamanPolicy extends KebijakanDasar
{
    protected string $modul = 'peminjaman';

    public function viewAny(User $user): bool
    {
        return $this->izin($user, 'lihat');
    }

    public function view(User $user, Peminjaman $peminjaman): bool
    {
        return $this->izin($user, 'lihat');
    }

    public function create(User $user): bool
    {
        return $this->izin($user, 'tambah');
    }

    public function update(User $user, Peminjaman $peminjaman): bool
    {
        return $this->izin($user, 'ubah') && $peminjaman->status === StatusPeminjaman::Diajukan;
    }

    public function delete(User $user, Peminjaman $peminjaman): bool
    {
        return $this->izin($user, 'hapus') && $peminjaman->status === StatusPeminjaman::Diajukan;
    }

    public function tolak(User $user, Peminjaman $peminjaman): bool
    {
        return $this->izin($user, 'tolak') && $peminjaman->bolehMenjadi(StatusPeminjaman::Ditolak);
    }

    public function serahkan(User $user, Peminjaman $peminjaman): bool
    {
        return $this->izin($user, 'serahkan') && $peminjaman->bolehMenjadi(StatusPeminjaman::Dipinjam);
    }

    public function kembalikan(User $user, Peminjaman $peminjaman): bool
    {
        return $this->izin($user, 'kembalikan') && $peminjaman->bolehMenjadi(StatusPeminjaman::SudahDikembalikan);
    }
}
