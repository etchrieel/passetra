<?php

namespace App\Http\Requests\Master;

use App\Enums\AsalAset;
use App\Enums\KelompokPenyusutan;
use App\Enums\KondisiAset;
use App\Http\Requests\PermintaanForm;
use App\Models\Aset;
use App\Models\KategoriAset;
use Illuminate\Validation\Rule;

/**
 * Formulir aset. Menambah aset di master data = aset lama (saldo awal).
 * Aset hasil pengadaan dibuat otomatis saat barang diterima.
 *
 * Kolom nilai (perolehan, residu, kategori penyusutan, kategori, tanggal)
 * dikunci bila aset berasal dari pengadaan atau sudah memiliki penyusutan/
 * transaksi; hanya data deskriptif yang boleh diubah.
 *
 * DITETAPKAN (dosen): umur ekonomis ditentukan oleh kategori penyusutan
 * (Kelompok 1–4 / Bangunan), dan akumulasi penyusutan awal dihitung otomatis
 * dari tanggal perolehan s.d. tanggal saldo awal (metode garis lurus).
 */
class AsetRequest extends PermintaanForm
{
    public function authorize(): bool
    {
        $aset = $this->route('aset');

        return $aset ? $this->user()->can('update', $aset) : $this->user()->can('create', Aset::class);
    }

    public function rules(): array
    {
        $aset = $this->route('aset');

        $deskriptif = [
            'nama' => ['required', 'string', 'max:150'],
            'ruangan_id' => ['required', 'integer', Rule::exists('ruangan', 'id')],
            'merek' => ['nullable', 'string', 'max:100'],
            'nomor_seri' => ['nullable', 'string', 'max:100'],
            'spesifikasi' => ['nullable', 'string', 'max:2000'],
            'kondisi' => ['required', Rule::enum(KondisiAset::class)],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ];

        if ($aset && ! $aset->nilaiBolehDiubah()) {
            return $deskriptif;
        }

        return array_merge($deskriptif, [
            'kategori_aset_id' => ['required', 'integer', Rule::exists('kategori_aset', 'id')->where('aktif', true)],
            'sumber_dana_id' => ['required', 'integer', Rule::exists('sumber_dana', 'id')],
            'tanggal_perolehan' => ['required', 'date', 'before_or_equal:today'],
            'nilai_perolehan' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'nilai_residu' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'lte:nilai_perolehan'],
            'kelompok_penyusutan' => ['required', Rule::enum(KelompokPenyusutan::class)],
        ]);
    }

    /** Data tervalidasi siap simpan: umur dari kategori penyusutan, akumulasi awal dihitung otomatis. */
    public function dataAset(): array
    {
        $data = $this->validated();

        if (array_key_exists('kategori_aset_id', $data)) {
            $kategori = KategoriAset::query()->findOrFail($data['kategori_aset_id']);
            $kelompok = $kategori->disusutkan
                ? KelompokPenyusutan::from($data['kelompok_penyusutan'])
                : KelompokPenyusutan::TidakDisusutkan;

            $aset = $this->route('aset');
            $tanggalSaldoAwal = $aset?->tanggal_saldo_awal && $aset->tanggal_saldo_awal->gte(\Illuminate\Support\Carbon::parse($data['tanggal_perolehan'])->endOfMonth()->startOfDay())
                ? $aset->tanggal_saldo_awal
                : Aset::tanggalSaldoAwalOtomatis($data['tanggal_perolehan']);

            $data['nilai_residu'] = $data['nilai_residu'] ?? 0;
            $data['kelompok_penyusutan'] = $kelompok->value;
            $data['umur_ekonomis_bulan'] = $kelompok->umurBulan();
            $data['tanggal_saldo_awal'] = $tanggalSaldoAwal->toDateString();
            $data['akumulasi_penyusutan_awal'] = Aset::hitungAkumulasiAwal(
                $data['nilai_perolehan'], $data['nilai_residu'], $kelompok->umurBulan(),
                $data['tanggal_perolehan'], $tanggalSaldoAwal,
            );
            $data['asal'] = AsalAset::SaldoAwal->value;
        }

        return $data;
    }

    public function attributes(): array
    {
        return [
            'nama' => 'nama aset',
            'kategori_aset_id' => 'kategori aset',
            'ruangan_id' => 'ruangan',
            'sumber_dana_id' => 'sumber dana',
            'nomor_seri' => 'nomor seri',
            'tanggal_perolehan' => 'tanggal perolehan',
            'nilai_perolehan' => 'nilai perolehan',
            'nilai_residu' => 'nilai residu',
            'kelompok_penyusutan' => 'kategori penyusutan',
            'kondisi' => 'kondisi',
        ];
    }

    protected function pesanKhusus(): array
    {
        return [
            'nilai_residu.lte' => 'Nilai residu tidak boleh lebih besar dari nilai perolehan. Perkecil nilai residu atau isi 0.',
            'nilai_residu.required' => 'Nilai residu wajib diisi. Isi 0 bila aset tidak bernilai di akhir masa manfaat.',
            'kelompok_penyusutan.required' => 'Kategori penyusutan wajib dipilih. Pilih kelompok yang sesuai dengan jenis aset, atau "Tidak disusutkan".',
        ];
    }
}
