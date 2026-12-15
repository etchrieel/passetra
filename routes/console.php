<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Jadwal PASSETRA
|--------------------------------------------------------------------------
| Di server sekolah (Windows/XAMPP), daftarkan Task Scheduler yang menjalankan
| setiap menit:
|   C:\xampp\php\php.exe C:\xampp\htdocs\passetra\artisan schedule:run
|
| Penyusutan TAHUN LALU dijalankan otomatis setiap Januari pada tanggal & jam di
| config('passetra.penyusutan'). Bila server mati pada jadwal tersebut,
| jalankan manual dari menu Transaksi → Penyusutan atau:
|   php artisan passetra:penyusutan
*/

Schedule::command('passetra:penyusutan')
    ->yearlyOn(
        1,
        (int) config('passetra.penyusutan.jadwal_tanggal', 1),
        (string) config('passetra.penyusutan.jadwal_jam', '01:00')
    )
    ->withoutOverlapping();
