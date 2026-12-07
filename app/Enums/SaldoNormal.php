<?php

namespace App\Enums;

use App\Enums\Concerns\PunyaTampilan;

enum SaldoNormal: string
{
    use PunyaTampilan;

    case Debit = 'debit';
    case Kredit = 'kredit';

    public function label(): string
    {
        return match ($this) {
            self::Debit => 'Debit',
            self::Kredit => 'Kredit',
        };
    }
}
