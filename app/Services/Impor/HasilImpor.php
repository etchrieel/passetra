<?php

namespace App\Services\Impor;

/**
 * Hasil impor. Bila ada galat, TIDAK ADA baris yang disimpan (semua atau
 * tidak sama sekali) dan seluruh galat dilaporkan per nomor baris Excel.
 */
final class HasilImpor
{
    public int $dibuat = 0;

    public int $diperbarui = 0;

    /** @var array<int, string> */
    public array $galat = [];

    public function tambahGalat(int $barisExcel, string $pesan): void
    {
        $this->galat[] = "Baris {$barisExcel}: {$pesan}";
    }

    public function berhasil(): bool
    {
        return $this->galat === [];
    }

    public function ringkasan(): string
    {
        if (! $this->berhasil()) {
            return 'Impor dibatalkan karena '.count($this->galat).' kesalahan; tidak ada data yang disimpan. '
                .'Perbaiki baris yang disebutkan pada berkas, lalu unggah ulang.';
        }

        return "Impor berhasil: {$this->dibuat} data baru, {$this->diperbarui} data diperbarui.";
    }
}
