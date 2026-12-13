<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Dasar Form Request PASSETRA. Pesan kesalahan berbahasa Indonesia, tampil
 * di bawah isian yang salah, dan selalu memuat penyebab + cara memperbaikinya.
 * Turunan cukup mengisi rules(), attributes(), dan (bila perlu) pesanKhusus().
 */
abstract class PermintaanForm extends FormRequest
{
    /**
     * Pesan umum per aturan ada di lang/id/validation.php (berlaku juga untuk
     * validasi impor). Di sini hanya pesan khusus per isian dari turunan.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->pesanKhusus();
    }

    /** @return array<string, string> */
    protected function pesanKhusus(): array
    {
        return [];
    }
}
