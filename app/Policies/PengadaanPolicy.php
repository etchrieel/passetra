<?php

namespace App\Policies;

use App\Enums\StatusPengadaan;
use App\Models\Pengadaan;
use App\Models\User;

/**
 * Izin peran + syarat status. Tombol aksi di UI ditampilkan hanya bila
 * kebijakan mengizinkan (mis. @can('setujui', $pengadaan)).
 */
class PengadaanPolicy extends KebijakanDasar
{
    protected string $modul = 'pengadaan';

    public function viewAny(User $user): bool
    {
        return $this->izin($user, 'lihat');
    }

    public function view(User $user, Pengadaan $pengadaan): bool
    {
        return $this->izin($user, 'lihat');
    }

    public function create(User $user): bool
    {
        return $this->izin($user, 'tambah');
    }

    public function update(User $user, Pengadaan $pengadaan): bool
    {
        return $this->izin($user, 'ubah') && $pengadaan->status === StatusPengadaan::Draf;
    }

    public function delete(User $user, Pengadaan $pengadaan): bool
    {
        return $this->izin($user, 'hapus') && $pengadaan->status === StatusPengadaan::Draf;
    }

    public function ajukan(User $user, Pengadaan $pengadaan): bool
    {
        return $this->izin($user, 'ajukan') && $pengadaan->bolehMenjadi(StatusPengadaan::Diajukan);
    }

    public function setujui(User $user, Pengadaan $pengadaan): bool
    {
        return $this->izin($user, 'setujui') && $pengadaan->bolehMenjadi(StatusPengadaan::Disetujui);
    }

    public function tolak(User $user, Pengadaan $pengadaan): bool
    {
        return $this->izin($user, 'tolak') && $pengadaan->bolehMenjadi(StatusPengadaan::Ditolak);
    }

    public function terimaBarang(User $user, Pengadaan $pengadaan): bool
    {
        return $this->izin($user, 'terima_barang') && $pengadaan->bolehMenjadi(StatusPengadaan::BarangDiterima);
    }

    public function bayar(User $user, Pengadaan $pengadaan): bool
    {
        return $this->izin($user, 'bayar') && $pengadaan->bolehMenjadi(StatusPengadaan::SudahDibayar);
    }
}
