<?php

namespace App\Http\Requests\Transaksi;

use App\Http\Requests\PermintaanForm;
use Illuminate\Database\Eloquent\Model;

/**
 * Penolakan transaksi (pengadaan, peminjaman, penghapusan). Alasan wajib.
 * Hak akses: ability "tolak" pada model di route.
 */
class AlasanPenolakanRequest extends PermintaanForm
{
    public function authorize(): bool
    {
        $model = collect($this->route()->parameters())->first(fn ($p) => $p instanceof Model);

        return $model !== null && $this->user()->can('tolak', $model);
    }

    public function rules(): array
    {
        return [
            'alasan' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['alasan' => 'alasan penolakan'];
    }

    protected function pesanKhusus(): array
    {
        return [
            'alasan.min' => 'Alasan penolakan terlalu singkat. Jelaskan alasannya minimal 5 karakter agar pemohon memahami.',
        ];
    }
}
