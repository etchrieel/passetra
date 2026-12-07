<?php

namespace App\Enums;

use App\Enums\Concerns\PunyaTampilan;

/**
 * Hanya dua peran yang memiliki akun. Siswa, guru, tenaga kependidikan,
 * dan Akunting TIDAK memiliki akun.
 */
enum Peran: string
{
    use PunyaTampilan;

    case Sarpras = 'sarpras';
    case KepalaSekolah = 'kepala_sekolah';

    public function label(): string
    {
        return match ($this) {
            self::Sarpras => 'Sarpras (Petugas Aset)',
            self::KepalaSekolah => 'Kepala Sekolah',
        };
    }
}
