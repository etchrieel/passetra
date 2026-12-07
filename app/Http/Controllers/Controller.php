<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;

abstract class Controller
{
    use AuthorizesRequests;

    /** Jumlah baris per halaman daftar, dari query ?per_halaman= bila sah. */
    protected function perHalaman(): int
    {
        $pilihan = config('passetra.pilihan_per_halaman', [15]);
        $diminta = (int) request()->query('per_halaman');

        return in_array($diminta, $pilihan, true) ? $diminta : (int) config('passetra.per_halaman', 15);
    }

    protected function berhasil(string $route, mixed $parameter, string $pesan): RedirectResponse
    {
        return redirect()->route($route, $parameter)->with('berhasil', $pesan);
    }
}
