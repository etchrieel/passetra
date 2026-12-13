<?php

namespace App\Http\Requests\Master;

use App\Http\Requests\PermintaanForm;
use App\Models\Ruangan;
use Illuminate\Validation\Rule;

class RuanganRequest extends PermintaanForm
{
    public function authorize(): bool
    {
        $ruangan = $this->route('ruangan');

        return $ruangan ? $this->user()->can('update', $ruangan) : $this->user()->can('create', Ruangan::class);
    }

    public function rules(): array
    {
        $ruangan = $this->route('ruangan');

        return [
            'kode' => ['required', 'string', 'max:30', Rule::unique('ruangan', 'kode')->ignore($ruangan?->id)],
            'nama' => ['required', 'string', 'max:150'],
            'gedung' => ['required', 'string', 'max:100'],
            'lantai' => ['required', 'string', 'max:20'],
            'penanggung_jawab' => ['required', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'aktif' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'kode' => 'kode ruangan',
            'nama' => 'nama ruangan',
            'penanggung_jawab' => 'penanggung jawab',
            'gedung' => 'gedung',
            'lantai' => 'lantai',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['aktif' => $this->boolean('aktif', true)]);
    }
}
