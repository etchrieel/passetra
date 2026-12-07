<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\ServiceProvider;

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
    }
}
