<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\PermintaanForm;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Login dengan username + kata sandi. Dibatasi 5 percobaan gagal per menit
 * per (username, IP).
 */
class LoginRequest extends PermintaanForm
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ];
    }

    public function attributes(): array
    {
        return ['username' => 'username', 'password' => 'password'];
    }

    /** @throws ValidationException */
    public function autentikasi(): void
    {
        $kunci = Str::lower((string) $this->input('username')).'|'.$this->ip();

        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            event(new Lockout($this));
            $detik = RateLimiter::availableIn($kunci);

            throw ValidationException::withMessages([
                'username' => "Terlalu banyak percobaan masuk. Tunggu {$detik} detik, lalu coba lagi.",
            ]);
        }

        $kredensial = [
            'username' => $this->input('username'),
            'password' => $this->input('password'),
            'aktif' => true,
        ];

        if (! Auth::attempt($kredensial, $this->boolean('ingat'))) {
            RateLimiter::hit($kunci, 60);

            throw ValidationException::withMessages([
                'username' => 'Username atau password salah, atau akun tidak aktif. Periksa ejaan dan tombol Caps Lock, lalu coba lagi.',
            ]);
        }

        RateLimiter::clear($kunci);
    }
}
