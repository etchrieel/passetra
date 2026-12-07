<?php

namespace App\Enums;

use App\Enums\Concerns\PunyaTampilan;
use App\Enums\Concerns\PunyaTransisi;
use App\Enums\Concerns\StatusDenganTransisi;

enum StatusAset: string implements StatusDenganTransisi
{
    use PunyaTampilan, PunyaTransisi;

    case Tersedia = 'tersedia';
    case Dipinjam = 'dipinjam';
    case Perbaikan = 'perbaikan';
    case RusakBerat = 'rusak_berat';
    case Dihapus = 'dihapus';

    public static function awal(): static
    {
        return self::Tersedia;
    }

    /**
     * DITETAPKAN SEKOLAH: transisi status aset mengikuti aturan berikut:
     * - Dipinjam hanya dari Tersedia, kembali ke Tersedia saat dikembalikan;
     * - Perbaikan dari Tersedia/Dipinjam/RusakBerat, selesai → Tersedia,
     *   tidak dapat diperbaiki → RusakBerat;
     * - Dihapus hanya dari Tersedia/RusakBerat setelah penghapusan disetujui.
     */
    public function transisi(): array
    {
        return match ($this) {
            self::Tersedia => [self::Dipinjam, self::Perbaikan, self::RusakBerat, self::Dihapus],
            self::Dipinjam => [self::Tersedia, self::Perbaikan, self::RusakBerat],
            self::Perbaikan => [self::Tersedia, self::RusakBerat],
            self::RusakBerat => [self::Perbaikan, self::Dihapus],
            self::Dihapus => [],
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Tersedia => 'Tersedia',
            self::Dipinjam => 'Dipinjam',
            self::Perbaikan => 'Dalam perbaikan',
            self::RusakBerat => 'Rusak berat',
            self::Dihapus => 'Dihapus',
        };
    }

    public function ikon(): string
    {
        return match ($this) {
            self::Tersedia => 'check-circle',
            self::Dipinjam => 'arrow-right-circle',
            self::Perbaikan => 'wrench-screwdriver',
            self::RusakBerat => 'exclamation-triangle',
            self::Dihapus => 'archive-box-x-mark',
        };
    }

    public function nada(): string
    {
        return match ($this) {
            self::Tersedia => 'berhasil',
            self::Dipinjam => 'informasi',
            self::Perbaikan => 'peringatan',
            self::RusakBerat => 'bahaya',
            self::Dihapus => 'netral',
        };
    }
}
