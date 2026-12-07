<?php

namespace App\Support;

/**
 * Bantuan nilai uang. Semua penjumlahan dan perbandingan dilakukan dalam
 * satuan sen (integer) agar tidak terjadi galat pembulatan float.
 */
final class Uang
{
    public static function keSen(float|int|string|null $nilai): int
    {
        if ($nilai === null || $nilai === '') {
            return 0;
        }

        return (int) round(((float) $nilai) * 100);
    }

    /** Sen → string desimal 2 angka, cocok untuk kolom DECIMAL(15,2). */
    public static function dariSen(int $sen): string
    {
        $tanda = $sen < 0 ? '-' : '';
        $sen = abs($sen);

        return $tanda.intdiv($sen, 100).'.'.str_pad((string) ($sen % 100), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Format rupiah untuk tampilan dan pesan. Nilai negatif selalu memakai
     * tanda minus (bukan tanda kurung atau warna saja), sesuai ketentuan UI.
     * Contoh: -1234567.5 → "-Rp 1.234.567,50".
     */
    public static function format(float|int|string|null $nilai, bool $denganSen = true): string
    {
        $angka = (float) ($nilai ?? 0);
        $tanda = $angka < 0 ? '-' : '';

        return $tanda.'Rp '.number_format(abs($angka), $denganSen ? 2 : 0, ',', '.');
    }
}
