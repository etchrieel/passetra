<?php

namespace App\Enums;

use App\Enums\Concerns\PunyaTampilan;

enum JenisPeminjam: string
{
    use PunyaTampilan;

    case Siswa = 'siswa';
    case Guru = 'guru';
    case TenagaKependidikan = 'tenaga_kependidikan';

    public function label(): string
    {
        return match ($this) {
            self::Siswa => 'Siswa',
            self::Guru => 'Guru',
            self::TenagaKependidikan => 'Tenaga Kependidikan',
        };
    }

    public function ikon(): string
    {
        return match ($this) {
            self::Siswa => 'academic-cap',
            self::Guru => 'user',
            self::TenagaKependidikan => 'briefcase',
        };
    }

    /** Label isian nomor induk sesuai jenis peminjam. */
    public function labelNomorInduk(): string
    {
        return match ($this) {
            self::Siswa => 'NIS/NISN',
            self::Guru, self::TenagaKependidikan => 'NIP/NIY',
        };
    }

    /** Kelas wajib untuk siswa; jabatan/unit untuk guru dan tenaga kependidikan. */
    public function wajibKelas(): bool
    {
        return $this === self::Siswa;
    }
}
