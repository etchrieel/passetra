<?php

namespace App\Enums;

use App\Enums\Concerns\PunyaTampilan;
use App\Enums\Concerns\PunyaTransisi;
use App\Enums\Concerns\StatusDenganTransisi;

enum StatusJurnal: string implements StatusDenganTransisi
{
    use PunyaTampilan, PunyaTransisi;

    case Draf = 'draf';
    case Diposting = 'diposting';

    public static function awal(): static
    {
        return self::Draf;
    }

    public function transisi(): array
    {
        return match ($this) {
            self::Draf => [self::Diposting],
            self::Diposting => [],
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::Diposting => 'Diposting',
        };
    }

    public function ikon(): string
    {
        return match ($this) {
            self::Draf => 'pencil-square',
            self::Diposting => 'lock-closed',
        };
    }

    public function nada(): string
    {
        return match ($this) {
            self::Draf => 'peringatan',
            self::Diposting => 'berhasil',
        };
    }
}
