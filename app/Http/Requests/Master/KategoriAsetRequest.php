<?php

namespace App\Http\Requests\Master;

use App\Http\Requests\PermintaanForm;
use App\Models\KategoriAset;
use Illuminate\Validation\Rule;

class KategoriAsetRequest extends PermintaanForm
{
    public function authorize(): bool
    {
        $kategori = $this->route('kategoriAset');

        return $kategori ? $this->user()->can('update', $kategori) : $this->user()->can('create', KategoriAset::class);
    }

    public function rules(): array
    {
        $kategori = $this->route('kategoriAset');
        $akun = ['nullable', 'integer', Rule::exists('akun', 'id')->where('aktif', true)];

        return [
            // Kode dipakai di kode aset ({KATEGORI}); hanya huruf, angka, tanda hubung.
            'kode' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-]+$/', Rule::unique('kategori_aset', 'kode')->ignore($kategori?->id)],
            'nama' => ['required', 'string', 'max:150'],
            'disusutkan' => ['boolean'],
            'umur_ekonomis_bulan' => ['nullable', 'integer', 'min:1', 'max:1200', Rule::requiredIf($this->boolean('disusutkan'))],
            'akun_aset_id' => $akun,
            'akun_akumulasi_id' => $akun,
            'akun_beban_penyusutan_id' => $akun,
            'akun_beban_pemeliharaan_id' => $akun,
            'akun_kerugian_penghapusan_id' => $akun,
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'aktif' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return array_merge([
            'kode' => 'kode kategori',
            'nama' => 'nama kategori',
            'umur_ekonomis_bulan' => 'umur ekonomis (bulan)',
        ], KategoriAset::KOLOM_AKUN);
    }

    protected function pesanKhusus(): array
    {
        return [
            'kode.regex' => 'Kode kategori hanya boleh berisi huruf, angka, dan tanda hubung (tanpa spasi). Contoh: ELK atau OLR-1.',
            'umur_ekonomis_bulan.required' => 'Umur ekonomis wajib diisi untuk kategori yang disusutkan. Isi dalam bulan, mis. 60 untuk 5 tahun.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'aktif' => $this->boolean('aktif', true),
            'disusutkan' => $this->boolean('disusutkan', true),
            'kode' => strtoupper(trim((string) $this->input('kode'))),
        ]);
    }
}
