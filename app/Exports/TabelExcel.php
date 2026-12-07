<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Satu lembar Excel laporan: baris keterangan (kop, judul, periode),
 * judul kolom, data, dan baris total. Nilai uang disimpan sebagai ANGKA
 * (bukan teks) dengan format ribuan; negatif memakai tanda minus.
 */
class TabelExcel implements FromArray, ShouldAutoSize, WithColumnFormatting, WithStyles, WithTitle
{
    public const FORMAT_UANG = '#,##0.00;-#,##0.00';

    /**
     * @param  array<int, string>  $keterangan  baris teks di atas tabel
     * @param  array<int, string>  $kolom  judul kolom
     * @param  array<int, array<int, mixed>>  $baris  data
     * @param  array<int, int>  $indeksUang  indeks kolom (0-based) yang berisi uang
     * @param  array<int, array<int, mixed>>  $total  baris total (opsional, dicetak tebal)
     */
    public function __construct(
        private readonly string $judulLembar,
        private readonly array $keterangan,
        private readonly array $kolom,
        private readonly array $baris,
        private readonly array $indeksUang = [],
        private readonly array $total = [],
    ) {}

    public function array(): array
    {
        $isi = array_map(fn ($k) => [$k], $this->keterangan);
        $isi[] = [];
        $isi[] = $this->kolom;

        foreach ($this->baris as $b) {
            $isi[] = $b;
        }

        if ($this->baris === []) {
            $isi[] = ['Tidak ada data pada periode ini.'];
        }

        foreach ($this->total as $t) {
            $isi[] = $t;
        }

        return $isi;
    }

    public function columnFormats(): array
    {
        $format = [];
        foreach ($this->indeksUang as $i) {
            $format[Coordinate::stringFromColumnIndex($i + 1)] = self::FORMAT_UANG;
        }

        return $format;
    }

    public function styles(Worksheet $sheet): array
    {
        $barisJudul = count($this->keterangan) + 2;
        $gaya = [
            1 => ['font' => ['bold' => true, 'size' => 13]],
            $barisJudul => ['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'F5F6F8']]],
        ];

        $awalTotal = $barisJudul + max(1, count($this->baris)) + 1;
        foreach (array_keys($this->total) as $i) {
            $gaya[$awalTotal + $i] = ['font' => ['bold' => true]];
        }

        return $gaya;
    }

    public function title(): string
    {
        return mb_substr($this->judulLembar, 0, 31);
    }
}
