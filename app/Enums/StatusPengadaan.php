<?php

namespace App\Enums;

use App\Enums\Concerns\PunyaTampilan;
use App\Enums\Concerns\PunyaTransisi;
use App\Enums\Concerns\StatusDenganTransisi;

enum StatusPengadaan: string implements StatusDenganTransisi
{
    use PunyaTampilan, PunyaTransisi;

    case Draf = 'draf';
    case Diajukan = 'diajukan';
    case Disetujui = 'disetujui';
    case BarangDiterima = 'barang_diterima';
    case SudahDibayar = 'sudah_dibayar';
    case Ditolak = 'ditolak';

    public static function awal(): static
    {
        return self::Draf;
    }

    public function transisi(): array
    {
        return match ($this) {
            self::Draf => [self::Diajukan],
            self::Diajukan => [self::Disetujui, self::Ditolak],
            self::Disetujui => [self::BarangDiterima],
            self::BarangDiterima => [self::SudahDibayar],
            self::SudahDibayar, self::Ditolak => [],
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::Diajukan => 'Diajukan',
            self::Disetujui => 'Disetujui',
            self::BarangDiterima => 'Barang diterima',
            self::SudahDibayar => 'Sudah dibayar',
            self::Ditolak => 'Ditolak',
        };
    }

    public function ikon(): string
    {
        return match ($this) {
            self::Draf => 'pencil-square',
            self::Diajukan => 'paper-airplane',
            self::Disetujui => 'check-circle',
            self::BarangDiterima => 'inbox-arrow-down',
            self::SudahDibayar => 'banknotes',
            self::Ditolak => 'x-circle',
        };
    }

    public function nada(): string
    {
        return match ($this) {
            self::Draf => 'netral',
            self::Diajukan => 'informasi',
            self::Disetujui, self::BarangDiterima => 'peringatan',
            self::SudahDibayar => 'berhasil',
            self::Ditolak => 'bahaya',
        };
    }

    /** Isi pengadaan (baris barang, sumber dana, total) hanya boleh diubah saat Draf. */
    public function bolehDiubah(): bool
    {
        return $this === self::Draf;
    }

    /** Pengadaan boleh dihapus selama belum dikonfirmasi Kepala Sekolah (Draf atau Diajukan). */
    public function bolehDihapus(): bool
    {
        return in_array($this, [self::Draf, self::Diajukan], true);
    }
}
