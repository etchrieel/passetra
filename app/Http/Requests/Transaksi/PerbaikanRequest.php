<?php

namespace App\Http\Requests\Transaksi;

use App\Http\Requests\PermintaanForm;
use App\Models\Perbaikan;
use Illuminate\Validation\Rule;

class PerbaikanRequest extends PermintaanForm
{
    public function authorize(): bool
    {
        $perbaikan = $this->route('perbaikan');

        return $perbaikan ? $this->user()->can('update', $perbaikan) : $this->user()->can('create', Perbaikan::class);
    }

    public function rules(): array
    {
        return [
            'aset_id' => ['required', 'integer', Rule::exists('aset', 'id')],
            'tanggal_lapor' => ['required', 'date', 'before_or_equal:today'],
            'pelapor' => ['required', 'string', 'max:150'],
            'keluhan' => ['required', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'aset_id' => 'aset',
            'tanggal_lapor' => 'tanggal lapor',
            'keluhan' => 'keluhan/kerusakan',
            'pelapor' => 'pelapor',
        ];
    }
}
