<?php

namespace App\Http\Requests\Transaksi;

use App\Http\Requests\PermintaanForm;

class KirimPerbaikanRequest extends PermintaanForm
{
    public function authorize(): bool
    {
        return $this->user()->can('kirim', $this->route('perbaikan'));
    }

    public function rules(): array
    {
        return [
            // Teks bebas: tidak ada master Pemasok.
            'nama_teknisi' => ['required', 'string', 'max:150'],
            'tanggal_kirim' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_teknisi' => 'nama teknisi/bengkel',
            'tanggal_kirim' => 'tanggal kirim',
        ];
    }
}
