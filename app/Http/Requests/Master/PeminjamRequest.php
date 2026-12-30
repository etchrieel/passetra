<?php

namespace App\Http\Requests\Master;

use App\Enums\JenisPeminjam;
use App\Http\Requests\PermintaanForm;
use App\Models\Peminjam;
use Illuminate\Validation\Rule;

class PeminjamRequest extends PermintaanForm
{
    public function authorize(): bool
    {
        $peminjam = $this->route('peminjam');

        return $peminjam ? $this->user()->can('update', $peminjam) : $this->user()->can('create', Peminjam::class);
    }

    public function rules(): array
    {
        $peminjam = $this->route('peminjam');
        $siswa = $this->input('jenis') === JenisPeminjam::Siswa->value;

        return [
            'jenis' => ['required', Rule::enum(JenisPeminjam::class)],
            'nomor_induk' => [
                'required', 'string', 'max:30',
                Rule::unique('peminjam', 'nomor_induk')
                    ->where('jenis', (string) $this->input('jenis'))
                    ->ignore($peminjam?->id),
            ],
            'nama' => ['required', 'string', 'max:150'],
            'kelas' => [Rule::requiredIf($siswa), 'nullable', 'string', 'max:20'],
            'jabatan_atau_unit' => [Rule::requiredIf(! $siswa), 'nullable', 'string', 'max:150'],
            'no_hp' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'aktif' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        $jenis = JenisPeminjam::tryFrom((string) $this->input('jenis'));

        return [
            'jenis' => 'jenis peminjam',
            'nomor_induk' => $jenis ? $jenis->labelNomorInduk() : 'nomor induk',
            'nama' => 'nama lengkap',
            'kelas' => 'kelas',
            'jabatan_atau_unit' => 'jabatan/unit',
            'no_hp' => 'nomor HP',
        ];
    }

    protected function pesanKhusus(): array
    {
        return [
            'kelas.required' => 'Kelas wajib diisi untuk siswa. Isi kelas, mis. "X A".',
            'nomor_induk.unique' => ':Attribute ":input" sudah terdaftar untuk jenis peminjam ini. Periksa apakah peminjam sudah ada di daftar.',
            'jabatan_atau_unit.required' => 'Jabatan/unit wajib diisi untuk guru dan tenaga kependidikan. Isi jabatan/unit, mis. "Wali Kelas" atau "Tata Usaha".',
            'no_hp.regex' => 'Nomor HP hanya boleh berisi angka, spasi, +, atau -. Contoh: 0812 3456 7890.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['aktif' => $this->boolean('aktif', true)]);

        if ($this->input('jenis') !== JenisPeminjam::Siswa->value) {
            $this->merge(['kelas' => null]);
        } else {
            $this->merge(['jabatan_atau_unit' => null]);
        }
    }
}
