<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\PermintaanForm;
use Illuminate\Validation\Rules\Password;

class GantiPasswordRequest extends PermintaanForm
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $minimal = (int) config('passetra.akun_awal.panjang_password_minimal', 8);

        return [
            'password_lama' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:password_lama', Password::min($minimal)->letters()->numbers()],
        ];
    }

    public function attributes(): array
    {
        return [
            'password_lama' => 'kata sandi saat ini',
            'password' => 'kata sandi baru',
        ];
    }

    protected function pesanKhusus(): array
    {
        $minimal = (int) config('passetra.akun_awal.panjang_password_minimal', 8);

        return [
            'password.min' => "Kata sandi baru minimal {$minimal} karakter. Tambah panjang kata sandi.",
            'password.letters' => 'Kata sandi baru harus memuat minimal satu huruf.',
            'password.numbers' => 'Kata sandi baru harus memuat minimal satu angka.',
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
        ];
    }
}
