<?php

namespace App\Enums;

use App\Enums\Concerns\PunyaTampilan;

/**
 * Hasil penilai berbobot penghapusan. Hanya saran; keputusan akhir ada di
 * Kepala Sekolah. Ambang batas diatur di
 * config('passetra.penilaian_penghapusan.ambang').
 */
enum HasilRekomendasi: string
{
    use PunyaTampilan;

    case DisarankanDihapus = 'disarankan_dihapus';
    case Dipertimbangkan = 'dipertimbangkan';
    case Dipertahankan = 'dipertahankan';

    public static function dariSkor(float $skor): self
    {
        $ambang = config('passetra.penilaian_penghapusan.ambang');

        return match (true) {
            $skor >= (float) $ambang['disarankan_dihapus'] => self::DisarankanDihapus,
            $skor >= (float) $ambang['dipertimbangkan'] => self::Dipertimbangkan,
            default => self::Dipertahankan,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::DisarankanDihapus => 'Disarankan dihapus',
            self::Dipertimbangkan => 'Perlu dipertimbangkan',
            self::Dipertahankan => 'Disarankan dipertahankan',
        };
    }

    public function ikon(): string
    {
        return match ($this) {
            self::DisarankanDihapus => 'trash',
            self::Dipertimbangkan => 'scale',
            self::Dipertahankan => 'shield-check',
        };
    }

    public function nada(): string
    {
        return match ($this) {
            self::DisarankanDihapus => 'bahaya',
            self::Dipertimbangkan => 'peringatan',
            self::Dipertahankan => 'berhasil',
        };
    }
}
