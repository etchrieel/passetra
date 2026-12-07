<?php

namespace App\Http\Requests\Transaksi;

use App\Http\Requests\PermintaanForm;
use App\Models\Penghapusan;
use Illuminate\Validation\Rule;

class PenghapusanRequest extends PermintaanForm
{
    public function authorize(): bool
    {
        $penghapusan = $this->route('penghapusan');

        return $penghapusan ? $this->user()->can('update', $penghapusan) : $this->user()->can('create', Penghapusan::class);
    }

    public function rules(): array
    {
        $aturan = [
            'tanggal_usul' => ['required', 'date', 'before_or_equal:today'],
            'alasan' => ['required', 'string', 'min:5', 'max:2000'],
            'rekomendasi_penghapusan_id' => ['nullable', 'integer', Rule::exists('rekomendasi_penghapusan', 'id')],
        ];

        if (! $this->route('penghapusan')) {
            $aturan['aset_id'] = ['required', 'integer', Rule::exists('aset', 'id')];
        }

        return $aturan;
    }

    public function attributes(): array
    {
        return [
            'aset_id' => 'aset',
            'tanggal_usul' => 'tanggal usul',
            'alasan' => 'alasan penghapusan',
            'rekomendasi_penghapusan_id' => 'rekomendasi',
        ];
    }

    protected function pesanKhusus(): array
    {
        return [
            'alasan.min' => 'Alasan penghapusan terlalu singkat. Jelaskan alasannya minimal 5 karakter.',
        ];
    }
}
