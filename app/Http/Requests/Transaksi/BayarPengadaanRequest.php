<?php

namespace App\Http\Requests\Transaksi;

use App\Http\Requests\PermintaanForm;

class BayarPengadaanRequest extends PermintaanForm
{
    public function authorize(): bool
    {
        return $this->user()->can('bayar', $this->route('pengadaan'));
    }

    public function rules(): array
    {
        return [
            'tanggal_dibayar' => ['required', 'date', 'before_or_equal:today'],
            'nomor_bukti_bayar' => ['required', 'string', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tanggal_dibayar' => 'tanggal dibayar',
            'nomor_bukti_bayar' => 'nomor bukti bayar',
        ];
    }
}
