<?php

namespace App\Services\Impor;

use App\Enums\JenisPeminjam;
use App\Imports\BacaBerkasExcel;
use App\Models\Peminjam;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Impor master Peminjam (siswa, guru, tenaga kependidikan) dari Excel.
 * Idempotent: baris dengan (jenis, nomor_induk) yang sudah ada diperbarui.
 */
class ImporPeminjamService
{
    private const ALIAS_JENIS = [
        'siswa' => 'siswa',
        'guru' => 'guru',
        'tenaga_kependidikan' => 'tenaga_kependidikan',
        'tendik' => 'tenaga_kependidikan',
    ];

    public function impor(UploadedFile|string $berkas): HasilImpor
    {
        $baris = Excel::toCollection(new BacaBerkasExcel, $berkas)->first() ?? collect();

        return $this->proses($baris);
    }

    /** @param  Collection<int, Collection<string, mixed>>  $baris */
    public function proses(Collection $baris): HasilImpor
    {
        $hasil = new HasilImpor;
        $siap = [];
        $sudahDilihat = [];

        foreach ($baris as $i => $sel) {
            $nomorBaris = $i + 2; // baris 1 = judul kolom
            $data = $this->normalisasi($sel->toArray());

            if ($this->kosong($data)) {
                continue;
            }

            $validator = Validator::make($data, [
                'jenis' => ['required', Rule::in(JenisPeminjam::nilai())],
                'nomor_induk' => ['required', 'string', 'max:30'],
                'nama' => ['required', 'string', 'max:150'],
                'kelas' => [Rule::requiredIf($data['jenis'] === JenisPeminjam::Siswa->value), 'nullable', 'string', 'max:20'],
                'jabatan_atau_unit' => ['nullable', 'string', 'max:150'],
                'no_hp' => ['nullable', 'string', 'max:20'],
                'aktif' => ['boolean'],
            ], [
                'jenis.required' => 'kolom jenis kosong. Isi "siswa", "guru", atau "tenaga kependidikan".',
                'jenis.in' => 'jenis tidak dikenali. Isi "siswa", "guru", atau "tenaga kependidikan".',
                'nomor_induk.required' => 'kolom nomor_induk kosong. Isi NIS/NISN untuk siswa atau NIP/NIY untuk guru dan tenaga kependidikan.',
                'nama.required' => 'kolom nama kosong. Isi nama lengkap peminjam.',
                'kelas.required' => 'kolom kelas wajib diisi untuk siswa. Isi kelas, mis. "X A".',
                'aktif.boolean' => 'kolom aktif tidak dikenali. Isi "ya" atau "tidak", atau kosongkan (dianggap ya).',
                '*.max' => 'kolom :attribute terlalu panjang (maksimal :max karakter). Persingkat isinya.',
            ]);

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $pesan) {
                    $hasil->tambahGalat($nomorBaris, $pesan);
                }

                continue;
            }

            $kunci = $data['jenis'].'|'.$data['nomor_induk'];
            if (isset($sudahDilihat[$kunci])) {
                $hasil->tambahGalat($nomorBaris, "nomor induk {$data['nomor_induk']} sudah ada di baris {$sudahDilihat[$kunci]} untuk jenis yang sama. Hapus salah satu baris.");

                continue;
            }
            $sudahDilihat[$kunci] = $nomorBaris;

            if ($data['jenis'] !== JenisPeminjam::Siswa->value) {
                $data['kelas'] = null;
            }

            $siap[] = $data;
        }

        if (! $hasil->berhasil()) {
            return $hasil;
        }

        if ($siap === []) {
            $hasil->tambahGalat(2, 'berkas tidak berisi data. Isi data mulai baris 2 di bawah judul kolom.');

            return $hasil;
        }

        DB::transaction(function () use ($siap, $hasil) {
            foreach ($siap as $data) {
                $peminjam = Peminjam::query()->updateOrCreate(
                    ['jenis' => $data['jenis'], 'nomor_induk' => $data['nomor_induk']],
                    [
                        'nama' => $data['nama'],
                        'kelas' => $data['kelas'],
                        'jabatan_atau_unit' => $data['jabatan_atau_unit'],
                        'no_hp' => $data['no_hp'],
                        'aktif' => $data['aktif'],
                    ]
                );

                $peminjam->wasRecentlyCreated ? $hasil->dibuat++ : $hasil->diperbarui++;
            }
        });

        return $hasil;
    }

    /** @return array<string, mixed> */
    private function normalisasi(array $sel): array
    {
        $jenis = SelImpor::kunci($sel['jenis'] ?? null);

        return [
            'jenis' => self::ALIAS_JENIS[$jenis] ?? $jenis,
            'nomor_induk' => SelImpor::teks($sel['nomor_induk'] ?? null),
            'nama' => SelImpor::teks($sel['nama'] ?? null),
            'kelas' => SelImpor::teks($sel['kelas'] ?? null),
            'jabatan_atau_unit' => SelImpor::teks($sel['jabatan_atau_unit'] ?? null),
            'no_hp' => SelImpor::teks($sel['no_hp'] ?? null),
            'aktif' => SelImpor::boolean($sel['aktif'] ?? null),
        ];
    }

    private function kosong(array $data): bool
    {
        return $data['jenis'] === null && $data['nomor_induk'] === null && $data['nama'] === null;
    }
}
