<?php

namespace App\Enums;

use App\Enums\Concerns\PunyaTampilan;

/**
 * Asal pencatatan aset di sistem.
 * DITETAPKAN SEKOLAH: aset lama (dimiliki sebelum sistem dipakai) dibedakan dari aset hasil
 * pengadaan melalui sistem agar saldo awal tidak membentuk jurnal pengadaan.
 */
enum AsalAset: string
{
    use PunyaTampilan;

    case SaldoAwal = 'saldo_awal';
    case Pengadaan = 'pengadaan';

    public function label(): string
    {
        return match ($this) {
            self::SaldoAwal => 'Aset lama (saldo awal)',
            self::Pengadaan => 'Pengadaan',
        };
    }

    public function ikon(): string
    {
        return match ($this) {
            self::SaldoAwal => 'archive-box',
            self::Pengadaan => 'shopping-cart',
        };
    }
}
