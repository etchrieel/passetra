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
        $lama = $this->route('penghapusan');
        // Sama seperti tanggal pinjam: tidak boleh sebelum hari ini. Saat mengubah usulan
        // lama, tanggal yang tidak diganti tetap diterima walau sudah lewat.
        $tanggalTetap = $lama?->tanggal_usul && $lama->tanggal_usul->toDateString() === (string) $this->input('tanggal_usul');

        $aturan = [
            'tanggal_usul' => array_merge(['required', 'date'], $tanggalTetap ? [] : ['after_or_equal:today']),
            'alasan' => ['required', 'string', 'min:5', 'max:2000'],
            'rekomendasi_penghapusan_id' => ['nullable', 'integer', Rule::exists('rekomendasi_penghapusan', 'id')],
        ];

        if (! $lama) {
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
            'tanggal_usul.after_or_equal' => 'Tanggal usul tidak boleh sebelum tanggal hari ini ('.now()->format('d-m-Y').'). Pilih hari ini atau tanggal sesudahnya.',
            'alasan.min' => 'Alasan penghapusan terlalu singkat. Jelaskan alasannya minimal 5 karakter.',
        ];
    }
}
