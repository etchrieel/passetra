<?php

namespace App\Enums;

use App\Enums\Concerns\PunyaTampilan;
use App\Enums\Concerns\PunyaTransisi;
use App\Enums\Concerns\StatusDenganTransisi;

enum StatusPerbaikan: string implements StatusDenganTransisi
{
    use PunyaTampilan, PunyaTransisi;

    case Dilaporkan = 'dilaporkan';
    case DikirimKeTeknisi = 'dikirim_ke_teknisi';
    case SelesaiDiperbaiki = 'selesai_diperbaiki';
    case TidakDapatDiperbaiki = 'tidak_dapat_diperbaiki';

    public static function awal(): static
    {
        return self::Dilaporkan;
    }

    public function transisi(): array
    {
        return match ($this) {
            self::Dilaporkan => [self::DikirimKeTeknisi],
            self::DikirimKeTeknisi => [self::SelesaiDiperbaiki, self::TidakDapatDiperbaiki],
            self::SelesaiDiperbaiki, self::TidakDapatDiperbaiki => [],
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Dilaporkan => 'Dilaporkan',
            self::DikirimKeTeknisi => 'Dikirim ke teknisi',
            self::SelesaiDiperbaiki => 'Selesai diperbaiki',
            self::TidakDapatDiperbaiki => 'Tidak dapat diperbaiki',
        };
    }

    public function ikon(): string
    {
        return match ($this) {
            self::Dilaporkan => 'flag',
            self::DikirimKeTeknisi => 'truck',
            self::SelesaiDiperbaiki => 'check-badge',
            self::TidakDapatDiperbaiki => 'no-symbol',
        };
    }

    public function nada(): string
    {
        return match ($this) {
            self::Dilaporkan => 'informasi',
            self::DikirimKeTeknisi => 'peringatan',
            self::SelesaiDiperbaiki => 'berhasil',
            self::TidakDapatDiperbaiki => 'bahaya',
        };
    }

    /** @return array<int, self> perbaikan yang belum selesai */
    public static function berjalan(): array
    {
        return [self::Dilaporkan, self::DikirimKeTeknisi];
    }
}
