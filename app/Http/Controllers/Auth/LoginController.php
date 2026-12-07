<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\LogAktivitas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->autentikasi();
        $request->session()->regenerate();

        $user = $request->user();
        $user->forceFill(['terakhir_login_at' => now()])->save();
        LogAktivitas::catat('masuk', $user, 'Masuk ke sistem: '.$user->username);

        return redirect()->intended(route('dasbor'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        if ($user = $request->user()) {
            LogAktivitas::catat('keluar', $user, 'Keluar dari sistem: '.$user->username);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
