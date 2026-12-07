<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Tahun ajaran sekolah (Juli – Juni).
 * ASUMSI: tahun ajaran dimulai 1 Juli, sesuai kalender pendidikan nasional.
 */
final class TahunAjaran
{
    public static function label(?Carbon $tanggal = null): string
    {
        $t = $tanggal ?? Carbon::today();
        $awal = $t->month >= 7 ? $t->year : $t->year - 1;

        return $awal.'/'.($awal + 1);
    }

    /** @return array{0: string, 1: string} rentang tanggal tahun ajaran berjalan */
    public static function rentang(?Carbon $tanggal = null): array
    {
        $t = $tanggal ?? Carbon::today();
        $awal = $t->month >= 7 ? $t->year : $t->year - 1;

        return [Carbon::create($awal, 7, 1)->toDateString(), Carbon::create($awal + 1, 6, 30)->toDateString()];
    }
}
