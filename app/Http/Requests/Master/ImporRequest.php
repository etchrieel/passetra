<?php

namespace App\Http\Requests\Master;

use App\Http\Requests\PermintaanForm;
use App\Models\Aset;
use App\Models\Peminjam;

/**
 * Unggah berkas impor Excel (peminjam atau aset lama). Jenis dari route.
 */
class ImporRequest extends PermintaanForm
{
    public function authorize(): bool
    {
        return match ($this->route('jenis')) {
            'peminjam' => $this->user()->can('impor', Peminjam::class),
            'aset' => $this->user()->can('impor', Aset::class),
            default => false,
        };
    }

    public function rules(): array
    {
        return [
            'berkas' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ];
    }

    public function attributes(): array
    {
        return ['berkas' => 'berkas Excel'];
    }
}
