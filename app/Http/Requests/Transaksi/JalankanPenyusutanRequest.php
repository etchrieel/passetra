<?php

namespace App\Http\Requests\Transaksi;

use App\Http\Requests\PermintaanForm;
use App\Models\Penyusutan;

class JalankanPenyusutanRequest extends PermintaanForm
{
    public function authorize(): bool
    {
        return $this->user()->can('jalankan', Penyusutan::class);
    }

    public function rules(): array
    {
        return [
            // Periode di masa depan ditolak oleh PenyusutanService (pesan di bawah isian periode).
            'periode' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ];
    }

    public function attributes(): array
    {
        return ['periode' => 'periode'];
    }

    protected function pesanKhusus(): array
    {
        return [
            'periode.regex' => 'Periode harus berformat TAHUN-BULAN, misalnya 2026-01. Pilih bulan dari daftar.',
        ];
    }
}
