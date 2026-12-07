<?php

use App\Exceptions\AturanBisnisException;
use App\Exceptions\TransisiStatusTidakSah;
use App\Http\Middleware\PastikanPenggunaAktif;
use App\Http\Middleware\WajibGantiPassword;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'aktif' => PastikanPenggunaAktif::class,
            'wajib.ganti.password' => WajibGantiPassword::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dasbor'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Pelanggaran aturan bisnis & transisi status tidak sah ditampilkan
        // kembali di formulir (di bawah isian terkait), bukan sebagai halaman galat.
        $tampilkan = function (string $pesan, string $isian, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $pesan, 'errors' => [$isian => [$pesan]]], 422);
            }

            return back()->withInput()->withErrors([$isian => $pesan]);
        };

        $exceptions->render(fn (AturanBisnisException $e, Request $request) => $tampilkan($e->getMessage(), $e->isian ?? 'umum', $request));

        $exceptions->render(fn (TransisiStatusTidakSah $e, Request $request) => $tampilkan($e->getMessage(), 'status', $request));

        $exceptions->dontReport([AturanBisnisException::class, TransisiStatusTidakSah::class]);
    })->create();
