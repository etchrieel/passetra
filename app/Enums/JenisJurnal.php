<?php

namespace App\Enums;

use App\Enums\Concerns\PunyaTampilan;

/**
 * Jenis jurnal otomatis. Kombinasi (sumber_type, sumber_id, jenis) unik,
 * sehingga satu transaksi sumber hanya membentuk satu jurnal per jenis.
 */
enum JenisJurnal: string
{
    use PunyaTampilan;

    case Pengadaan = 'pengadaan';
    case Perbaikan = 'perbaikan';
    case Penyusutan = 'penyusutan';
    case Penghapusan = 'penghapusan';

    public function label(): string
    {
        return match ($this) {
            self::Pengadaan => 'Pengadaan aset',
            self::Perbaikan => 'Biaya perbaikan',
            self::Penyusutan => 'Penyusutan',
            self::Penghapusan => 'Penghapusan aset',
        };
    }

    public function ikon(): string
    {
        return match ($this) {
            self::Pengadaan => 'shopping-cart',
            self::Perbaikan => 'wrench-screwdriver',
            self::Penyusutan => 'arrow-trending-down',
            self::Penghapusan => 'archive-box-x-mark',
        };
    }
}
