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
        // Akun boleh kosong (JournalService menolak/Draf bila akun belum diatur),
        // tetapi bila diisi harus akun aktif dengan jenis yang sesuai kolomnya.
        $akun = function (string $kolom): array {
            [$tipe, $saldoNormal] = KategoriAset::JENIS_AKUN[$kolom];
            $ada = Rule::exists('akun', 'id')->where('aktif', true)->where('tipe', $tipe->value);
            if ($saldoNormal) {
                $ada->where('saldo_normal', $saldoNormal->value);
            }

            return ['nullable', 'integer', $ada];
        };

        return [
            // Kode dipakai di kode aset ({KATEGORI}); hanya huruf, angka, tanda hubung.
            'kode' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-]+$/', Rule::unique('kategori_aset', 'kode')->ignore($kategori?->id)],
            'nama' => ['required', 'string', 'max:150'],
            'disusutkan' => ['boolean'],
            'umur_ekonomis_tahun' => ['nullable', 'integer', 'min:1', 'max:100', Rule::requiredIf($this->boolean('disusutkan'))],
            'akun_aset_id' => $akun('akun_aset_id'),
            'akun_akumulasi_id' => $akun('akun_akumulasi_id'),
            'akun_beban_penyusutan_id' => $akun('akun_beban_penyusutan_id'),
            'akun_beban_pemeliharaan_id' => $akun('akun_beban_pemeliharaan_id'),
            'akun_kerugian_penghapusan_id' => $akun('akun_kerugian_penghapusan_id'),
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'aktif' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return array_merge([
            'kode' => 'kode kategori',
            'nama' => 'nama kategori',
            'umur_ekonomis_tahun' => 'umur ekonomis (tahun)',
        ], KategoriAset::KOLOM_AKUN);
    }

    protected function pesanKhusus(): array
    {
        return [
            'kode.regex' => 'Kode kategori hanya boleh berisi huruf, angka, dan tanda hubung (tanpa spasi). Contoh: ELK atau OLR-1.',
            'umur_ekonomis_tahun.required' => 'Umur ekonomis wajib diisi untuk kategori yang disusutkan. Isi dalam tahun, mis. 4.',
            'umur_ekonomis_tahun.min' => 'Umur ekonomis minimal 1 tahun. Isi dalam tahun, mis. 4.',
            'umur_ekonomis_tahun.max' => 'Umur ekonomis maksimal 100 tahun. Periksa kembali isiannya.',
            'umur_ekonomis_tahun.integer' => 'Umur ekonomis harus bilangan bulat dalam tahun, tanpa koma. Contoh: 4.',
        ] + collect(KategoriAset::JENIS_AKUN)->mapWithKeys(fn (array $jenis, string $kolom) => [
            "{$kolom}.exists" => ucfirst(KategoriAset::KOLOM_AKUN[$kolom]).' harus akun aktif bertipe '.$jenis[0]->label()
                .($jenis[1] ? ' bersaldo normal '.$jenis[1]->label() : '').'. Pilih akun dari daftar.',
        ])->all();
    }

    /** Umur diisi dalam tahun, disimpan dalam bulan (× 12). */
    public function validated($key = null, $default = null)
    {
        $data = parent::validated();
        if (array_key_exists('umur_ekonomis_tahun', $data)) {
            $tahun = $data['umur_ekonomis_tahun'];
            unset($data['umur_ekonomis_tahun']);
            $data['umur_ekonomis_bulan'] = $tahun === null || $tahun === '' ? null : (int) $tahun * 12;
        }

        return $key === null ? $data : data_get($data, $key, $default);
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
