<?php

namespace App\Http\Requests\Master;

use App\Enums\SaldoNormal;
use App\Enums\TipeAkun;
use App\Http\Requests\PermintaanForm;
use App\Models\Akun;
use Illuminate\Validation\Rule;

class AkunRequest extends PermintaanForm
{
    public function authorize(): bool
    {
        $akun = $this->route('akun');

        return $akun ? $this->user()->can('update', $akun) : $this->user()->can('create', Akun::class);
    }

    public function rules(): array
    {
        $akun = $this->route('akun');

        return [
            // Format bagan akun sekolah: kelompok angka dipisah tanda hubung, mis. 1-1300.
            'kode' => ['required', 'string', 'max:30', 'regex:/^[0-9]+(-[0-9]+)*$/', Rule::unique('akun', 'kode')->ignore($akun?->id)],
            'nama' => ['required', 'string', 'max:150'],
            'tipe' => ['required', Rule::enum(TipeAkun::class)],
            'saldo_normal' => ['required', Rule::enum(SaldoNormal::class)],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'aktif' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'kode' => 'kode akun',
            'nama' => 'nama akun',
            'tipe' => 'tipe akun',
            'saldo_normal' => 'saldo normal',
        ];
    }

    protected function pesanKhusus(): array
    {
        return [
            'kode.regex' => 'Kode akun hanya boleh berisi angka yang dipisah tanda hubung, tanpa spasi atau huruf. Contoh: 1-1300 atau 5-2101.',
            'kode.unique' => 'Kode akun ":input" sudah dipakai akun lain. Gunakan kode lain sesuai bagan akun sekolah.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['aktif' => $this->boolean('aktif', true)]);

        // Saldo normal mengikuti tipe bila tidak dipilih (akumulasi penyusutan dipilih manual: Kredit).
        if (! $this->filled('saldo_normal') && ($tipe = TipeAkun::tryFrom((string) $this->input('tipe')))) {
            $this->merge(['saldo_normal' => $tipe->saldoNormal()->value]);
        }
    }
}
