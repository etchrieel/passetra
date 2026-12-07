<?php

namespace App\Services\Impor;

use App\Enums\AsalAset;
use App\Enums\KelompokPenyusutan;
use App\Enums\KondisiAset;
use App\Imports\BacaBerkasExcel;
use App\Models\Aset;
use App\Models\KategoriAset;
use App\Models\Ruangan;
use App\Models\SumberDana;
use App\Models\User;
use App\Services\PenomoranService;
use App\Support\Uang;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Impor aset lama (dimiliki sebelum sistem dipakai) dari Excel.
 *
 * - Kode kosong → dibuat otomatis; kode terisi → dipakai/diperbarui (idempotent).
 * - Aset yang sudah punya penyusutan atau transaksi tidak dapat diperbarui lewat impor.
 * - Tanggal saldo awal diisi otomatis (lihat Aset::booted): akumulasi_penyusutan_awal
 *   = posisi s.d. akhir bulan lalu; penyusutan sistem dimulai bulan berikutnya.
 * - Aset lama tidak membentuk jurnal pengadaan.
 */
class ImporAsetLamaService
{
    public function __construct(private readonly PenomoranService $penomoran) {}

    public function impor(UploadedFile|string $berkas, User $oleh): HasilImpor
    {
        $baris = Excel::toCollection(new BacaBerkasExcel, $berkas)->first() ?? collect();

        return $this->proses($baris, $oleh);
    }

    /** @param  Collection<int, Collection<string, mixed>>  $baris */
    public function proses(Collection $baris, User $oleh): HasilImpor
    {
        $hasil = new HasilImpor;
        $kategori = KategoriAset::query()->get()->keyBy('kode');
        $ruangan = Ruangan::query()->pluck('id', 'kode');
        $sumberDana = SumberDana::query()->pluck('id', 'kode');

        $siap = [];
        $kodeDilihat = [];

        foreach ($baris as $i => $sel) {
            $nomorBaris = $i + 2;
            $data = $this->normalisasi($sel->toArray());

            if ($data['nama'] === null && $data['kode_kategori'] === null && $data['nilai_perolehan'] === null) {
                continue;
            }

            $kat = $kategori->get((string) $data['kode_kategori']);
            // Kategori penyusutan (Kelompok 1–4 / Bangunan) menentukan umur ekonomis.
            $kelompok = $data['kategori_penyusutan'] instanceof KelompokPenyusutan ? $data['kategori_penyusutan'] : null;
            if ($kat && ! $kat->disusutkan) {
                $kelompok = KelompokPenyusutan::TidakDisusutkan;
            }
            if ($kelompok) {
                $data['umur_ekonomis_bulan'] = $kelompok->umurBulan();
            } elseif ($data['umur_ekonomis_bulan'] === null && $kat) {
                $data['umur_ekonomis_bulan'] = $kat->disusutkan ? $kat->umur_ekonomis_bulan : 0;
            }
            $data['kelompok_penyusutan'] = ($kelompok ?? (is_int($data['umur_ekonomis_bulan']) ? KelompokPenyusutan::dariUmur($data['umur_ekonomis_bulan']) : null))?->value;

            // Akumulasi awal kosong = dihitung otomatis s.d. tanggal saldo awal (garis lurus).
            if ($data['akumulasi_penyusutan_awal'] === null) {
                $data['akumulasi_penyusutan_awal'] = is_int($data['umur_ekonomis_bulan']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $data['tanggal_perolehan']) && is_numeric($data['nilai_perolehan']) && is_numeric($data['nilai_residu'])
                    ? Aset::hitungAkumulasiAwal($data['nilai_perolehan'], $data['nilai_residu'], $data['umur_ekonomis_bulan'],
                        $data['tanggal_perolehan'], Aset::tanggalSaldoAwalOtomatis($data['tanggal_perolehan']))
                    : 0;
            }

            $validator = Validator::make($data, [
                'kode' => ['nullable', 'string', 'max:50'],
                'nama' => ['required', 'string', 'max:150'],
                'kode_kategori' => ['required', Rule::in($kategori->keys()->all())],
                'kode_ruangan' => ['nullable', Rule::in($ruangan->keys()->all())],
                'kode_sumber_dana' => ['nullable', Rule::in($sumberDana->keys()->all())],
                'merek' => ['nullable', 'string', 'max:100'],
                'nomor_seri' => ['nullable', 'string', 'max:100'],
                'tanggal_perolehan' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                'nilai_perolehan' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
                'nilai_residu' => ['nullable', 'numeric', 'min:0', 'lte:nilai_perolehan'],
                'umur_ekonomis_bulan' => ['required', 'integer', 'min:0', 'max:1200'],
                'kategori_penyusutan_teks' => ['nullable', Rule::in($data['kategori_penyusutan'] instanceof KelompokPenyusutan ? [$data['kategori_penyusutan_teks']] : [])],
                'akumulasi_penyusutan_awal' => ['nullable', 'numeric', 'min:0'],
                'kondisi' => ['required', Rule::in(KondisiAset::nilai())],
            ], [
                'nama.required' => 'kolom nama kosong. Isi nama aset.',
                'kode_kategori.required' => 'kolom kode_kategori kosong. Isi kode kategori yang ada di Master data → Kategori aset.',
                'kode_kategori.in' => 'kode_kategori ":input" tidak ditemukan. Tambahkan kategorinya dulu atau perbaiki kodenya.',
                'kode_ruangan.in' => 'kode_ruangan ":input" tidak ditemukan. Tambahkan ruangannya dulu, perbaiki kodenya, atau kosongkan.',
                'kode_sumber_dana.in' => 'kode_sumber_dana ":input" tidak ditemukan. Perbaiki kodenya atau kosongkan.',
                'tanggal_perolehan.required' => 'kolom tanggal_perolehan kosong. Isi dengan format TAHUN-BULAN-TANGGAL, mis. 2020-07-15.',
                'tanggal_perolehan.date_format' => 'tanggal_perolehan ":input" tidak dikenali. Gunakan format TAHUN-BULAN-TANGGAL, mis. 2020-07-15.',
                'tanggal_perolehan.before_or_equal' => 'tanggal_perolehan tidak boleh di masa depan. Perbaiki tanggalnya.',
                'nilai_perolehan.required' => 'kolom nilai_perolehan kosong. Isi harga perolehan dalam rupiah tanpa titik, mis. 1500000.',
                'nilai_perolehan.numeric' => 'nilai_perolehan ":input" bukan angka. Isi angka tanpa huruf, mis. 1500000.',
                'nilai_residu.lte' => 'nilai_residu lebih besar dari nilai_perolehan. Isi nilai residu yang lebih kecil atau 0.',
                'kategori_penyusutan_teks.in' => 'kategori_penyusutan ":input" tidak dikenal. Isi 1, 2, 3, 4, "permanen", "tidak permanen", atau "tidak disusutkan".',
                'umur_ekonomis_bulan.required' => 'kolom umur_ekonomis_bulan kosong dan kategori tidak punya umur default. Isi umur ekonomis dalam bulan, mis. 60.',
                'umur_ekonomis_bulan.integer' => 'umur_ekonomis_bulan harus bilangan bulat (bulan), mis. 60.',
                'kondisi.required' => 'kolom kondisi kosong. Isi "baik", "rusak ringan", atau "rusak berat".',
                'kondisi.in' => 'kondisi ":input" tidak dikenali. Isi "baik", "rusak ringan", atau "rusak berat".',
                '*.numeric' => 'kolom :attribute harus berupa angka. Isi angka tanpa huruf.',
                '*.min' => 'kolom :attribute tidak boleh negatif.',
                '*.max' => 'kolom :attribute melebihi batas yang diizinkan. Periksa kembali isinya.',
            ]);

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $pesan) {
                    $hasil->tambahGalat($nomorBaris, $pesan);
                }

                continue;
            }

            $perolehanSen = Uang::keSen($data['nilai_perolehan']);
            $residuSen = Uang::keSen($data['nilai_residu']);
            $akumulasiSen = Uang::keSen($data['akumulasi_penyusutan_awal']);

            if ($akumulasiSen > $perolehanSen - $residuSen) {
                $hasil->tambahGalat($nomorBaris, 'akumulasi_penyusutan_awal melebihi nilai perolehan dikurangi nilai residu. Perbaiki nilai akumulasi.');

                continue;
            }

            if ($data['kode'] !== null) {
                if (isset($kodeDilihat[$data['kode']])) {
                    $hasil->tambahGalat($nomorBaris, "kode {$data['kode']} sudah dipakai di baris {$kodeDilihat[$data['kode']]}. Setiap aset harus berkode unik.");

                    continue;
                }
                $kodeDilihat[$data['kode']] = $nomorBaris;

                $ada = Aset::query()->where('kode', $data['kode'])->first();
                if ($ada && ($ada->asal !== AsalAset::SaldoAwal || $this->sudahDipakai($ada))) {
                    $hasil->tambahGalat($nomorBaris, "aset berkode {$data['kode']} sudah memiliki transaksi/penyusutan atau berasal dari pengadaan, sehingga tidak dapat diperbarui lewat impor. Hapus baris ini atau gunakan kode lain.");

                    continue;
                }
            }

            $data['kategori'] = $kategori->get($data['kode_kategori']);
            $data['ruangan_id'] = $data['kode_ruangan'] ? $ruangan->get($data['kode_ruangan']) : null;
            $data['sumber_dana_id'] = $data['kode_sumber_dana'] ? $sumberDana->get($data['kode_sumber_dana']) : null;
            $siap[] = $data;
        }

        if (! $hasil->berhasil()) {
            return $hasil;
        }

        if ($siap === []) {
            $hasil->tambahGalat(2, 'berkas tidak berisi data. Isi data mulai baris 2 di bawah judul kolom.');

            return $hasil;
        }

        DB::transaction(function () use ($siap, $hasil, $oleh) {
            foreach ($siap as $data) {
                $atribut = [
                    'nama' => $data['nama'],
                    'kategori_aset_id' => $data['kategori']->id,
                    'ruangan_id' => $data['ruangan_id'],
                    'sumber_dana_id' => $data['sumber_dana_id'],
                    'asal' => AsalAset::SaldoAwal,
                    'merek' => $data['merek'],
                    'nomor_seri' => $data['nomor_seri'],
                    'spesifikasi' => $data['spesifikasi'],
                    'tanggal_perolehan' => $data['tanggal_perolehan'],
                    'nilai_perolehan' => Uang::dariSen(Uang::keSen($data['nilai_perolehan'])),
                    'nilai_residu' => Uang::dariSen(Uang::keSen($data['nilai_residu'])),
                    'umur_ekonomis_bulan' => (int) $data['umur_ekonomis_bulan'],
                    'kelompok_penyusutan' => $data['kelompok_penyusutan'],
                    'akumulasi_penyusutan_awal' => Uang::dariSen(Uang::keSen($data['akumulasi_penyusutan_awal'])),
                    'kondisi' => $data['kondisi'],
                    'keterangan' => $data['keterangan'],
                ];

                $kode = $data['kode'] ?? $this->penomoran->berikutnya(
                    'aset',
                    Carbon::parse($data['tanggal_perolehan']),
                    ['KATEGORI' => $data['kategori']->kode]
                );

                $aset = Aset::query()->where('kode', $kode)->lockForUpdate()->first();
                if ($aset) {
                    $aset->fill($atribut)->save();
                    $hasil->diperbarui++;
                } else {
                    Aset::query()->create(array_merge($atribut, ['kode' => $kode, 'dibuat_oleh' => $oleh->id]));
                    $hasil->dibuat++;
                }
            }
        });

        return $hasil;
    }

    private function sudahDipakai(Aset $aset): bool
    {
        return $aset->penyusutan()->exists()
            || $aset->peminjamanDetail()->exists()
            || $aset->perbaikan()->exists()
            || $aset->penghapusan()->exists();
    }

    /** "1"/"kelompok 1"/"permanen"/"tidak permanen"/"tidak disusutkan" → KelompokPenyusutan. */
    private function kelompokDariTeks(?string $teks): ?KelompokPenyusutan
    {
        if ($teks === null) {
            return null;
        }
        $t = trim(preg_replace('/\s+/', ' ', str_replace(['_', '-'], ' ', mb_strtolower($teks))));
        $t = preg_replace('/^(kelompok|bangunan) /', '', $t);

        return match ($t) {
            '1', 'i' => KelompokPenyusutan::Kelompok1,
            '2', 'ii' => KelompokPenyusutan::Kelompok2,
            '3', 'iii' => KelompokPenyusutan::Kelompok3,
            '4', 'iv' => KelompokPenyusutan::Kelompok4,
            'permanen' => KelompokPenyusutan::BangunanPermanen,
            'tidak permanen', 'non permanen', 'semi permanen' => KelompokPenyusutan::BangunanTidakPermanen,
            'tidak disusutkan', '0' => KelompokPenyusutan::TidakDisusutkan,
            default => null,
        };
    }

    /** @return array<string, mixed> */
    private function normalisasi(array $sel): array
    {
        $umur = SelImpor::angka($sel['umur_ekonomis_bulan'] ?? null);
        $teksKelompok = SelImpor::teks($sel['kategori_penyusutan'] ?? null);

        return [
            'kode' => SelImpor::teks($sel['kode'] ?? null),
            'nama' => SelImpor::teks($sel['nama'] ?? null),
            'kode_kategori' => SelImpor::teks($sel['kode_kategori'] ?? null),
            'kode_ruangan' => SelImpor::teks($sel['kode_ruangan'] ?? null),
            'kode_sumber_dana' => SelImpor::teks($sel['kode_sumber_dana'] ?? null),
            'merek' => SelImpor::teks($sel['merek'] ?? null),
            'nomor_seri' => SelImpor::teks($sel['nomor_seri'] ?? null),
            'spesifikasi' => SelImpor::teks($sel['spesifikasi'] ?? null),
            'tanggal_perolehan' => SelImpor::tanggal($sel['tanggal_perolehan'] ?? null),
            'nilai_perolehan' => SelImpor::angka($sel['nilai_perolehan'] ?? null),
            'nilai_residu' => SelImpor::angka($sel['nilai_residu'] ?? null) ?? 0,
            'umur_ekonomis_bulan' => is_numeric($umur) && floor((float) $umur) === (float) $umur ? (int) $umur : $umur,
            'kategori_penyusutan_teks' => $teksKelompok,
            'kategori_penyusutan' => $this->kelompokDariTeks($teksKelompok),
            'akumulasi_penyusutan_awal' => SelImpor::angka($sel['akumulasi_penyusutan_awal'] ?? null),
            'kondisi' => SelImpor::kunci($sel['kondisi'] ?? null) ?? KondisiAset::Baik->value,
            'keterangan' => SelImpor::teks($sel['keterangan'] ?? null),
        ];
    }
}
