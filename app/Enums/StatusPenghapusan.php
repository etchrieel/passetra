<?php

namespace App\Enums;

use App\Enums\Concerns\PunyaTampilan;
use App\Enums\Concerns\PunyaTransisi;
use App\Enums\Concerns\StatusDenganTransisi;

/**
 * DITETAPKAN SEKOLAH: keputusan penghapusan cukup Disetujui atau Ditolak
 * (tanpa pilihan cara penghapusan). "Diusulkan" hanya keadaan menunggu
 * keputusan Kepala Sekolah setelah Sarpras mengusulkan.
 */
enum StatusPenghapusan: string implements StatusDenganTransisi
{
    use PunyaTampilan, PunyaTransisi;

    case Diusulkan = 'diusulkan';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';

    public static function awal(): static
    {
        return self::Diusulkan;
    }

    public function transisi(): array
    {
        return match ($this) {
            self::Diusulkan => [self::Disetujui, self::Ditolak],
            self::Disetujui, self::Ditolak => [],
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Diusulkan => 'Diusulkan',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
        };
    }

    public function ikon(): string
    {
        return match ($this) {
            self::Diusulkan => 'paper-airplane',
            self::Disetujui => 'check-circle',
            self::Ditolak => 'x-circle',
        };
    }

    public function nada(): string
    {
        return match ($this) {
            self::Diusulkan => 'informasi',
            self::Disetujui => 'berhasil',
            self::Ditolak => 'bahaya',
        };
    }
}
