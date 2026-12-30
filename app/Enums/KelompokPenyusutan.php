<?php

namespace App\Enums;

/**
 * Kelompok harta berwujud untuk penyusutan (tabel tarif penyusutan fiskal,
 * PMK 72/2023). PASSETRA memakai METODE GARIS LURUS; tarif saldo menurun
 * hanya ditampilkan sebagai informasi.
 *
 * Masa manfaat menentukan umur ekonomis aset (disimpan dalam bulan), sehingga
 * penyusutan per tahun = (nilai perolehan − nilai residu) ÷ masa manfaat (tahun).
 */
enum KelompokPenyusutan: string
{
    case Kelompok1 = 'kelompok_1';
    case Kelompok2 = 'kelompok_2';
    case Kelompok3 = 'kelompok_3';
    case Kelompok4 = 'kelompok_4';
    case BangunanPermanen = 'bangunan_permanen';
    case BangunanTidakPermanen = 'bangunan_tidak_permanen';
    case TidakDisusutkan = 'tidak_disusutkan';

    public function label(): string
    {
        return match ($this) {
            self::Kelompok1 => 'Kelompok 1',
            self::Kelompok2 => 'Kelompok 2',
            self::Kelompok3 => 'Kelompok 3',
            self::Kelompok4 => 'Kelompok 4',
            self::BangunanPermanen => 'Bangunan permanen',
            self::BangunanTidakPermanen => 'Bangunan tidak permanen',
            self::TidakDisusutkan => 'Tidak disusutkan',
        };
    }

    /** "I. Bukan bangunan", "II. Bangunan", atau null. */
    public function golongan(): ?string
    {
        return match ($this) {
            self::Kelompok1, self::Kelompok2, self::Kelompok3, self::Kelompok4 => 'I. Bukan bangunan',
            self::BangunanPermanen, self::BangunanTidakPermanen => 'II. Bangunan',
            self::TidakDisusutkan => null,
        };
    }

    public function masaManfaatTahun(): int
    {
        return match ($this) {
            self::Kelompok1 => 4,
            self::Kelompok2 => 8,
            self::Kelompok3 => 16,
            self::Kelompok4 => 20,
            self::BangunanPermanen => 20,
            self::BangunanTidakPermanen => 10,
            self::TidakDisusutkan => 0,
        };
    }

    public function umurBulan(): int
    {
        return $this->masaManfaatTahun() * 12;
    }

    /** Tarif garis lurus per tahun, dalam persen. */
    public function tarifGarisLurus(): float
    {
        return $this->masaManfaatTahun() > 0 ? round(100 / $this->masaManfaatTahun(), 2) : 0.0;
    }

    /** Tarif saldo menurun per tahun (informasi saja); bangunan tidak punya. */
    public function tarifSaldoMenurun(): ?float
    {
        return $this->golongan() === 'I. Bukan bangunan' ? $this->tarifGarisLurus() * 2 : null;
    }

    public function contoh(): string
    {
        return match ($this) {
            self::Kelompok1 => 'Mebel kayu/rotan, komputer, laptop, printer, scanner, proyektor, ponsel, sepeda motor, peralatan dapur.',
            self::Kelompok2 => 'Mebel logam (lemari/rak besi), AC, kipas angin, mobil operasional, mesin ringan (mesin jahit, pompa air).',
            self::Kelompok3 => 'Mesin industri berat: mesin tekstil, mesin pengolahan kayu, mesin pertambangan selain migas.',
            self::Kelompok4 => 'Mesin berat konstruksi, lokomotif dan gerbong kereta, kapal di atas 1.000 DWT.',
            self::BangunanPermanen => 'Gedung sekolah, ruang kelas, laboratorium, aula berkonstruksi beton/bata.',
            self::BangunanTidakPermanen => 'Bangunan semi permanen dari kayu/bambu/baja ringan, mis. kantin, pos satpam, gudang sementara.',
            self::TidakDisusutkan => 'Tanah, barang habis pakai, atau aset yang nilainya tidak berkurang.',
        };
    }

    /** Teks singkat untuk pilihan, mis. "Kelompok 1 — 4 tahun, 25% per tahun". */
    public function teksPilihan(): string
    {
        if ($this === self::TidakDisusutkan) {
            return $this->label();
        }

        return $this->label().' — '.$this->masaManfaatTahun().' tahun, '.str_replace('.', ',', (string) $this->tarifGarisLurus()).'% per tahun';
    }

    /** Tebakan kelompok dari umur ekonomis (untuk data lama yang belum punya kelompok). */
    public static function dariUmur(?int $umurBulan): ?self
    {
        return match ((int) $umurBulan) {
            0 => self::TidakDisusutkan,
            48 => self::Kelompok1,
            96 => self::Kelompok2,
            120 => self::BangunanTidakPermanen,
            192 => self::Kelompok3,
            240 => self::Kelompok4,
            default => null,
        };
    }

    /** @return array<string, array<string, string>> golongan => [nilai => teks] untuk <optgroup>. */
    public static function pilihanBergolongan(): array
    {
        $hasil = [];
        foreach (self::cases() as $k) {
            $hasil[$k->golongan() ?? 'Lainnya'][$k->value] = $k->teksPilihan();
        }

        return $hasil;
    }

    /** Data untuk Alpine (pratinjau perhitungan di formulir). */
    public static function untukJs(): array
    {
        $hasil = [];
        foreach (self::cases() as $k) {
            $hasil[$k->value] = ['umur' => $k->umurBulan(), 'tarif' => $k->tarifGarisLurus(), 'tahun' => $k->masaManfaatTahun()];
        }

        return $hasil;
    }
}
