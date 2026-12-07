<?php

namespace App\Enums;

use App\Enums\Concerns\PunyaTampilan;

enum TipeAkun: string
{
    use PunyaTampilan;

    case Aset = 'aset';
    case Kewajiban = 'kewajiban';
    case Ekuitas = 'ekuitas';
    case Pendapatan = 'pendapatan';
    case Beban = 'beban';

    public function label(): string
    {
        return match ($this) {
            self::Aset => 'Aset',
            self::Kewajiban => 'Kewajiban',
            self::Ekuitas => 'Ekuitas / Aset neto',
            self::Pendapatan => 'Pendapatan',
            self::Beban => 'Beban',
        };
    }

    public function saldoNormal(): SaldoNormal
    {
        return match ($this) {
            self::Aset, self::Beban => SaldoNormal::Debit,
            self::Kewajiban, self::Ekuitas, self::Pendapatan => SaldoNormal::Kredit,
        };
    }
}
