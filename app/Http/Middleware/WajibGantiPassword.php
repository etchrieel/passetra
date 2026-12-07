<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun awal dibuat dengan wajib_ganti_password = true. Sampai sandi diganti,
 * pengguna hanya boleh membuka halaman ganti sandi dan keluar.
 */
class WajibGantiPassword
{
    private const ROUTE_BEBAS = ['password.ganti', 'password.ganti.simpan', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->wajib_ganti_password && ! $request->routeIs(...self::ROUTE_BEBAS)) {
            return redirect()->route('password.ganti')
                ->with('peringatan', 'Demi keamanan, ganti kata sandi awal Anda sebelum memakai PASSETRA.');
        }

        return $next($request);
    }
}
