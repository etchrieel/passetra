<?php

namespace App\Services\Penyusutan;

use App\Support\Uang;

/**
 * Ringkasan satu kali proses penyusutan bulanan.
 */
final class HasilPenyusutan
{
    public int $diproses = 0;

    public int $sudahAda = 0;

    public int $totalSen = 0;

    /** @var array<int, array{kode: string, nama: string, alasan: string}> */
    public array $dilewati = [];

    public function __construct(public readonly string $periode) {}

    public function catatDiproses(int $nilaiSen): void
    {
        $this->diproses++;
        $this->totalSen += $nilaiSen;
    }

    public function catatDilewati(string $kode, string $nama, string $alasan): void
    {
        $this->dilewati[] = ['kode' => $kode, 'nama' => $nama, 'alasan' => $alasan];
    }

    public function total(): string
    {
        return Uang::dariSen($this->totalSen);
    }

    public function ringkasan(): string
    {
        $teks = "Penyusutan periode {$this->periode}: {$this->diproses} aset disusutkan, total ".Uang::format($this->total()).'.';

        if ($this->sudahAda > 0) {
            $teks .= " {$this->sudahAda} aset sudah disusutkan sebelumnya (tidak diulang).";
        }

        if ($this->dilewati !== []) {
            $teks .= ' '.count($this->dilewati).' aset dilewati; lihat rinciannya.';
        }

        return $teks;
    }
}
