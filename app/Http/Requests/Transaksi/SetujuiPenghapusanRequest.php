<?php

namespace App\Http\Requests\Transaksi;

use App\Http\Requests\PermintaanForm;

class SetujuiPenghapusanRequest extends PermintaanForm
{
    public function authorize(): bool
    {
        return $this->user()->can('setujui', $this->route('penghapusan'));
    }

    public function rules(): array
    {
        return [
            'tanggal_penghapusan' => ['required', 'date', 'before_or_equal:today'],
            'catatan_keputusan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tanggal_penghapusan' => 'tanggal penghapusan',
            'catatan_keputusan' => 'catatan keputusan',
        ];
    }
}
