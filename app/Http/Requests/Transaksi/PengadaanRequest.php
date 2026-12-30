<?php

namespace App\Http\Requests\Transaksi;

use App\Http\Requests\PermintaanForm;
use App\Models\KategoriAset;
use App\Models\Pengadaan;
use App\Support\Uang;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Formulir pengadaan bertabel baris. Barang berbeda = baris berbeda; barang
 * yang sama cukup satu baris dengan isian jumlah (DITETAPKAN SEKOLAH).
 */
class PengadaanRequest extends PermintaanForm
{
    public function authorize(): bool
    {
        $pengadaan = $this->route('pengadaan');

        return $pengadaan ? $this->user()->can('update', $pengadaan) : $this->user()->can('create', Pengadaan::class);
    }

    protected function prepareForValidation(): void
    {
        $tanggal = trim((string) $this->input('tanggal', ''));

        // Terima format DD/MM/YYYY, DD-MM-YYYY, atau DDMMYYYY selain YYYY-MM-DD.
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $tanggal, $m)) {
            $this->merge(['tanggal' => sprintf('%s-%02d-%02d', $m[3], (int) $m[2], (int) $m[1])]);
        } elseif (preg_match('/^(\d{2})(\d{2})(\d{4})$/', $tanggal, $m)) {
            $this->merge(['tanggal' => "{$m[3]}-{$m[2]}-{$m[1]}"]);
        }
    }

    public function rules(): array
    {
        return [
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'unit_pemohon' => ['required', 'string', 'max:150'],
            'keperluan' => ['required', 'string', 'max:2000'],
            'sumber_dana_id' => ['required', 'integer', Rule::exists('sumber_dana', 'id')->where('aktif', true)],
            'nama_penyedia' => ['nullable', 'string', 'max:150'],
            'catatan' => ['nullable', 'string', 'max:2000'],

            'baris' => ['required', 'array', 'min:1', 'max:100'],
            'baris.*.kategori_aset_id' => ['required', 'integer', Rule::exists('kategori_aset', 'id')->where('aktif', true)],
            'baris.*.ruangan_id' => ['required', 'integer', Rule::exists('ruangan', 'id')],
            'baris.*.nama_barang' => ['required', 'string', 'max:150'],
            'baris.*.merek' => ['nullable', 'string', 'max:100'],
            'baris.*.spesifikasi' => ['nullable', 'string', 'max:1000'],
            'baris.*.jumlah' => ['required', 'integer', 'min:1', 'max:1000'],
            'baris.*.harga_satuan' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999999.99'],
            'baris.*.umur_ekonomis_tahun' => ['nullable', 'integer', 'min:1', 'max:100'],
            'baris.*.nilai_residu_satuan' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $totalSen = 0;
                $disusutkan = KategoriAset::query()->where('disusutkan', true)->pluck('id')->all();

                foreach ((array) $this->input('baris', []) as $i => $baris) {
                    // Umur ekonomis wajib bila kategori disusutkan (terisi otomatis dari kategori).
                    if (in_array((int) ($baris['kategori_aset_id'] ?? 0), $disusutkan, true)
                        && blank($baris['umur_ekonomis_tahun'] ?? null)) {
                        $validator->errors()->add(
                            "baris.{$i}.umur_ekonomis_tahun",
                            'Umur ekonomis baris '.($i + 1).' wajib diisi karena kategorinya disusutkan. Isi dalam tahun, mis. 4.'
                        );
                    }
                    $hargaSen = Uang::keSen($baris['harga_satuan'] ?? 0);
                    if (Uang::keSen($baris['nilai_residu_satuan'] ?? 0) > $hargaSen) {
                        $validator->errors()->add(
                            "baris.{$i}.nilai_residu_satuan",
                            'Nilai residu baris '.($i + 1).' lebih besar dari harga satuan. Perkecil nilai residu atau isi 0.'
                        );
                    }
                    $totalSen += $hargaSen * (int) ($baris['jumlah'] ?? 0);
                }

                if ($totalSen > Uang::keSen('9999999999999.99')) {
                    $validator->errors()->add('baris', 'Total pengadaan melebihi batas yang dapat disimpan. Pecah menjadi beberapa pengadaan.');
                }
            },
        ];
    }

    /** @return array<string, mixed> data header */
    public function dataHeader(): array
    {
        return collect($this->validated())->except('baris')->all();
    }

    /** @return array<int, array<string, mixed>> */
    public function dataBaris(): array
    {
        // Umur diisi dalam tahun, disimpan dalam bulan (× 12).
        return array_map(function (array $b) {
            $tahun = $b['umur_ekonomis_tahun'] ?? null;
            unset($b['umur_ekonomis_tahun']);
            $b['umur_ekonomis_bulan'] = $tahun === null || $tahun === '' ? null : (int) $tahun * 12;

            return $b;
        }, array_values($this->validated('baris')));
    }

    public function attributes(): array
    {
        return [
            'tanggal' => 'tanggal pengadaan',
            'unit_pemohon' => 'unit pemohon',
            'sumber_dana_id' => 'sumber dana',
            'nama_penyedia' => 'nama penyedia',
            'baris' => 'baris barang',
            'baris.*.kategori_aset_id' => 'kategori aset baris :position',
            'baris.*.ruangan_id' => 'ruangan baris :position',
            'baris.*.nama_barang' => 'nama barang baris :position',
            'baris.*.jumlah' => 'jumlah baris :position',
            'baris.*.harga_satuan' => 'harga satuan baris :position',
            'baris.*.umur_ekonomis_tahun' => 'umur ekonomis baris :position',
            'baris.*.nilai_residu_satuan' => 'nilai residu baris :position',
        ];
    }

    protected function pesanKhusus(): array
    {
        return [
            'baris.required' => 'Belum ada baris barang. Tambahkan minimal satu barang.',
            'baris.min' => 'Belum ada baris barang. Tambahkan minimal satu barang.',
            'baris.*.harga_satuan.gt' => 'Harga satuan baris :position harus lebih dari 0. Isi harga per unit dalam rupiah.',
            'baris.*.umur_ekonomis_tahun.min' => 'Umur ekonomis baris :position minimal 1 tahun.',
            'baris.*.umur_ekonomis_tahun.integer' => 'Umur ekonomis baris :position harus bilangan bulat dalam tahun. Contoh: 4.',
            'baris.*.ruangan_id.required' => 'Ruangan tujuan baris :position wajib dipilih. Buka "Rincian" pada baris itu lalu pilih ruangan.',
            'baris.*.nilai_residu_satuan.required' => 'Nilai residu baris :position wajib diisi. Isi 0 bila tidak ada nilai sisa.',
            'baris.*.jumlah.min' => 'Jumlah baris :position minimal 1. Isi banyaknya unit barang yang sama.',
        ];
    }
}
