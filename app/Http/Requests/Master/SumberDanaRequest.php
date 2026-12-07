<?php

namespace App\Http\Requests\Master;

use App\Http\Requests\PermintaanForm;
use App\Models\SumberDana;
use Illuminate\Validation\Rule;

class SumberDanaRequest extends PermintaanForm
{
    public function authorize(): bool
    {
        $sumberDana = $this->route('sumberDana');

        return $sumberDana ? $this->user()->can('update', $sumberDana) : $this->user()->can('create', SumberDana::class);
    }

    public function rules(): array
    {
        $sumberDana = $this->route('sumberDana');

        return [
            'kode' => ['required', 'string', 'max:30', Rule::unique('sumber_dana', 'kode')->ignore($sumberDana?->id)],
            'nama' => ['required', 'string', 'max:150'],
            'akun_bank_id' => ['nullable', 'integer', Rule::exists('akun', 'id')->where('aktif', true)],
            // DITETAPKAN SEKOLAH: saldo diisi manual (boleh 0 / negatif tidak diizinkan).
            'saldo' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'aktif' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'kode' => 'kode sumber dana',
            'nama' => 'nama sumber dana',
            'akun_bank_id' => 'akun bank/kas',
            'saldo' => 'saldo',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['aktif' => $this->boolean('aktif', true)]);
    }
}
