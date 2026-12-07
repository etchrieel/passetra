<?php

namespace App\Enums;

use App\Enums\Concerns\PunyaTampilan;

/**
 * DITETAPKAN SEKOLAH: kondisi fisik aset tiga tingkat (Baik, Rusak ringan, Rusak berat).
 * Dipakai sebagai faktor "kondisi" pada penilaian penghapusan.
 */
enum KondisiAset: string
{
    use PunyaTampilan;

    case Baik = 'baik';
    case RusakRingan = 'rusak_ringan';
    case RusakBerat = 'rusak_berat';

    public function label(): string
    {
        return match ($this) {
            self::Baik => 'Baik',
            self::RusakRingan => 'Rusak ringan',
            self::RusakBerat => 'Rusak berat',
        };
    }

    public function ikon(): string
    {
        return match ($this) {
            self::Baik => 'face-smile',
            self::RusakRingan => 'exclamation-circle',
            self::RusakBerat => 'exclamation-triangle',
        };
    }

    public function nada(): string
    {
        return match ($this) {
            self::Baik => 'berhasil',
            self::RusakRingan => 'peringatan',
            self::RusakBerat => 'bahaya',
        };
    }
}
