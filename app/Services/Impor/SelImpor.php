<?php

namespace App\Services\Impor;

use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Shared\Date as TanggalExcel;
use Throwable;

/**
 * Normalisasi nilai sel Excel menjadi tipe yang dapat divalidasi.
 */
final class SelImpor
{
    public static function teks(mixed $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        // Angka panjang yang terbaca sebagai float (mis. NIS) diubah tanpa notasi ilmiah.
        if (is_float($nilai) && floor($nilai) === $nilai) {
            $nilai = number_format($nilai, 0, '', '');
        }

        $teks = trim((string) $nilai);

        return $teks === '' ? null : $teks;
    }

    /** "1.500.000", "Rp 1.500.000,50", 1500000 → "1500000.50"; tidak sah → nilai asli (agar gagal validasi). */
    public static function angka(mixed $nilai): mixed
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        if (is_int($nilai) || is_float($nilai)) {
            return $nilai;
        }

        $teks = str_ireplace(['rp', ' '], '', trim((string) $nilai));

        if (str_contains($teks, ',')) {
            $teks = str_replace(['.', ','], ['', '.'], $teks);
        } elseif (substr_count($teks, '.') > 1) {
            $teks = str_replace('.', '', $teks);
        }

        return is_numeric($teks) ? $teks : $nilai;
    }

    /** Nomor seri tanggal Excel, "2024-01-31", atau "31-01-2024" / "31/01/2024" → "Y-m-d". */
    public static function tanggal(mixed $nilai): ?string
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        if (is_numeric($nilai)) {
            try {
                return Carbon::instance(TanggalExcel::excelToDateTimeObject((float) $nilai))->toDateString();
            } catch (Throwable) {
                return (string) $nilai;
            }
        }

        $teks = trim((string) $nilai);
        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d'] as $format) {
            try {
                $tanggal = Carbon::createFromFormat('!'.$format, $teks);
            } catch (Throwable) {
                continue;
            }

            if ($tanggal !== false && $tanggal->format($format) === $teks) {
                return $tanggal->toDateString();
            }
        }

        return $teks;
    }

    /** Kosong → $bawaan; "ya/1/aktif/true" → true; "tidak/0/nonaktif/false" → false. */
    public static function boolean(mixed $nilai, bool $bawaan = true): mixed
    {
        if ($nilai === null || $nilai === '') {
            return $bawaan;
        }

        $teks = mb_strtolower(trim((string) $nilai));

        return match (true) {
            in_array($teks, ['ya', 'y', '1', 'aktif', 'true'], true) => true,
            in_array($teks, ['tidak', 't', '0', 'nonaktif', 'false'], true) => false,
            default => $nilai,
        };
    }

    /** "Tenaga Kependidikan" / "tenaga-kependidikan" / "Rusak ringan" → snake_case. */
    public static function kunci(mixed $nilai): ?string
    {
        $teks = self::teks($nilai);

        return $teks === null ? null : preg_replace('/[\s\-]+/', '_', mb_strtolower($teks));
    }
}
