<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

/**
 * Templat impor kosong: hanya baris judul kolom, TANPA contoh data.
 * Kolom teks (mis. nomor induk, kode) diformat sebagai teks agar angka
 * panjang dan nol di depan tidak diubah Excel.
 */
class TemplateImpor implements FromArray, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithTitle
{
    /**
     * @param  array<int, string>  $kolom  judul kolom
     * @param  array<int, string>  $kolomTeks  judul kolom yang diformat teks
     */
    public function __construct(
        private readonly string $judul,
        private readonly array $kolom,
        private readonly array $kolomTeks = [],
    ) {}

    public static function peminjam(): self
    {
        return new self('Peminjam', [
            'jenis', 'nomor_induk', 'nama', 'kelas', 'jabatan_atau_unit', 'no_hp', 'aktif',
        ], ['nomor_induk', 'no_hp', 'kelas']);
    }

    public static function asetLama(): self
    {
        return new self('Aset lama', [
            'kode', 'nama', 'kode_kategori', 'kode_ruangan', 'kode_sumber_dana', 'merek', 'nomor_seri',
            'spesifikasi', 'tanggal_perolehan', 'nilai_perolehan', 'nilai_residu', 'kategori_penyusutan',
            'akumulasi_penyusutan_awal', 'kondisi', 'keterangan',
        ], ['kode', 'kode_kategori', 'kode_ruangan', 'kode_sumber_dana', 'nomor_seri', 'kategori_penyusutan']);
    }

    public function array(): array
    {
        return [];
    }

    public function headings(): array
    {
        return $this->kolom;
    }

    public function title(): string
    {
        return $this->judul;
    }

    public function columnFormats(): array
    {
        $format = [];
        foreach ($this->kolom as $i => $nama) {
            if (in_array($nama, $this->kolomTeks, true)) {
                $huruf = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
                $format[$huruf] = NumberFormat::FORMAT_TEXT;
            }
        }

        return $format;
    }
}
