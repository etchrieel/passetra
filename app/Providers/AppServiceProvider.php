<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Validator as Validasi;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Penomoran halaman sesuai Design System (target sentuh 44 px, label Indonesia).
        Paginator::defaultView('vendor.pagination.passetra');
        Paginator::defaultSimpleView('vendor.pagination.passetra');

        // Nama hari & bulan dalam bahasa Indonesia (translatedFormat).
        Carbon::setLocale(config('app.locale', 'id'));

        // :date pada aturan tanggal: "today" → "tanggal hari ini", tanggal → 13-12-2026,
        // nama isian lain → labelnya (mis. "tanggal pinjam").
        foreach (['before', 'before_or_equal', 'after', 'after_or_equal', 'date_equals'] as $aturan) {
            Validator::replacer($aturan, function (string $pesan, string $isian, string $rule, array $parameter, Validasi $validator) {
                return str_replace(':date', self::tanggalTerbaca((string) ($parameter[0] ?? ''), $validator), $pesan);
            });
        }
    }

    private static function tanggalTerbaca(string $nilai, Validasi $validator): string
    {
        return match (strtolower($nilai)) {
            'today' => 'tanggal hari ini',
            'tomorrow' => 'tanggal besok',
            'yesterday' => 'tanggal kemarin',
            default => strtotime($nilai) !== false
                ? Carbon::parse($nilai)->format('d-m-Y')
                : $validator->getDisplayableAttribute($nilai),
        };
    }
}
