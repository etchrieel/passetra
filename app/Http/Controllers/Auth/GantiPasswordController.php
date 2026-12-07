<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\GantiPasswordRequest;
use App\Models\LogAktivitas;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GantiPasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.ganti-password');
    }

    public function update(GantiPasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->forceFill([
            'password' => $request->validated('password'),
            'wajib_ganti_password' => false,
        ])->save();

        $request->session()->regenerate();
        LogAktivitas::catat('ganti_password', $user, 'Mengganti kata sandi: '.$user->username);

        return redirect()->route('dasbor')->with('berhasil', 'Kata sandi berhasil diganti.');
    }
}
