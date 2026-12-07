<?php

namespace App\Http\Requests\Transaksi;

use App\Enums\KondisiAset;
use App\Http\Requests\PermintaanForm;
use App\Support\Uang;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Menutup perbaikan. hasil_akhir:
 *   'selesai'     → Selesai diperbaiki (aset Tersedia)
 *   'tidak_dapat' → Tidak dapat diperbaiki (aset Rusak berat)
 */
class SelesaikanPerbaikanRequest extends PermintaanForm
{
    public function authorize(): bool
    {
        return $this->user()->can('selesaikan', $this->route('perbaikan'));
    }

    public function rules(): array
    {
        return [
            'hasil_akhir' => ['required', Rule::in(['selesai', 'tidak_dapat'])],
            'tanggal_selesai' => ['required', 'date'], // boleh setelah hari ini (perkiraan selesai)
            'biaya' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'sumber_dana_id' => ['nullable', 'integer', Rule::exists('sumber_dana', 'id')->where('aktif', true)],
            'hasil' => ['nullable', 'string', 'max:2000'],
            'kondisi_setelah' => ['nullable', Rule::enum(KondisiAset::class), Rule::requiredIf($this->input('hasil_akhir') === 'selesai')],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (Uang::keSen($this->input('biaya')) > 0 && ! $this->filled('sumber_dana_id')) {
                    $validator->errors()->add(
                        'sumber_dana_id',
                        'Biaya perbaikan lebih dari 0 sehingga sumber dana pembayaran wajib dipilih. Pilih sumber dana, atau isi biaya 0.'
                    );
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'hasil_akhir' => 'hasil perbaikan',
            'tanggal_selesai' => 'tanggal selesai',
            'biaya' => 'biaya perbaikan',
            'sumber_dana_id' => 'sumber dana',
            'hasil' => 'keterangan hasil',
            'kondisi_setelah' => 'kondisi setelah perbaikan',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('biaya')) {
            $this->merge(['biaya' => 0]);
        }
    }
}
