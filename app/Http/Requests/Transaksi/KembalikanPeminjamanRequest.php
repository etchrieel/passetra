<?php

namespace App\Http\Requests\Transaksi;

use App\Enums\KondisiAset;
use App\Http\Requests\PermintaanForm;
use Illuminate\Validation\Rule;

class KembalikanPeminjamanRequest extends PermintaanForm
{
    public function authorize(): bool
    {
        return $this->user()->can('kembalikan', $this->route('peminjaman'));
    }

    public function rules(): array
    {
        return [
            // kondisi[<peminjaman_detail.id>] = baik | rusak_ringan | rusak_berat
            'kondisi' => ['required', 'array', 'min:1'],
            'kondisi.*' => ['required', Rule::enum(KondisiAset::class)],
            'catatan_pengembalian' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'kondisi' => 'kondisi saat kembali',
            'kondisi.*' => 'kondisi saat kembali',
            'catatan_pengembalian' => 'catatan pengembalian',
        ];
    }
}
