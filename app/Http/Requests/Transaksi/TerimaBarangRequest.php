<?php

namespace App\Http\Requests\Transaksi;

use App\Http\Requests\PermintaanForm;

class TerimaBarangRequest extends PermintaanForm
{
    public function authorize(): bool
    {
        return $this->user()->can('terimaBarang', $this->route('pengadaan'));
    }

    public function rules(): array
    {
        return [
            'tanggal_diterima' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    public function attributes(): array
    {
        return ['tanggal_diterima' => 'tanggal barang diterima'];
    }
}
