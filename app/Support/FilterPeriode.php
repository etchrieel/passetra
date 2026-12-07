<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Filter periode untuk daftar & laporan: rentang tanggal (dari, sampai)
 * ditambah pilihan cepat. Pilihan cepat mengisi rentang secara otomatis.
 */
final class FilterPeriode
{
    public const PILIHAN_CEPAT = [
        'hari_ini' => 'Hari ini',
        'minggu_ini' => 'Minggu ini',
        'bulan_ini' => 'Bulan ini',
        'bulan_lalu' => 'Bulan lalu',
        'triwulan_ini' => 'Triwulan',
        'semester_ini' => 'Semester',
        'tahun_ajaran' => 'Tahun ajaran',
        'tahun_ini' => 'Tahun ini',
        'tahun_lalu' => 'Tahun lalu',
    ];

    /** Pilihan cepat yang ditampilkan sebagai tombol segmen di laporan (prototipe S3). */
    public const PILIHAN_LAPORAN = ['bulan_ini', 'triwulan_ini', 'semester_ini', 'tahun_ajaran'];

    public function __construct(
        public readonly ?string $dari,
        public readonly ?string $sampai,
        public readonly ?string $cepat,
    ) {}

    public static function dariRequest(Request $request): self
    {
        $cepat = $request->query('periode_cepat');

        if (is_string($cepat) && array_key_exists($cepat, self::PILIHAN_CEPAT)) {
            [$dari, $sampai] = self::rentangCepat($cepat);

            return new self($dari, $sampai, $cepat);
        }

        return new self(self::tanggalSah($request->query('dari')), self::tanggalSah($request->query('sampai')), null);
    }

    /** @return array{0: string, 1: string} */
    public static function rentangCepat(string $cepat): array
    {
        $kini = Carbon::today();

        [$dari, $sampai] = match ($cepat) {
            'hari_ini' => [$kini->copy(), $kini->copy()],
            'minggu_ini' => [$kini->copy()->startOfWeek(), $kini->copy()->endOfWeek()],
            'bulan_lalu' => [$kini->copy()->subMonthNoOverflow()->startOfMonth(), $kini->copy()->subMonthNoOverflow()->endOfMonth()],
            'triwulan_ini' => [$kini->copy()->firstOfQuarter(), $kini->copy()->lastOfQuarter()],
            // Semester sekolah: Juli–Desember (ganjil) dan Januari–Juni (genap).
            'semester_ini' => $kini->month >= 7
                ? [$kini->copy()->setDate($kini->year, 7, 1), $kini->copy()->setDate($kini->year, 12, 31)]
                : [$kini->copy()->setDate($kini->year, 1, 1), $kini->copy()->setDate($kini->year, 6, 30)],
            'tahun_ajaran' => array_map(fn ($t) => Carbon::parse($t), TahunAjaran::rentang($kini)),
            'tahun_ini' => [$kini->copy()->startOfYear(), $kini->copy()->endOfYear()],
            'tahun_lalu' => [$kini->copy()->subYear()->startOfYear(), $kini->copy()->subYear()->endOfYear()],
            default => [$kini->copy()->startOfMonth(), $kini->copy()->endOfMonth()],
        };

        return [$dari->toDateString(), $sampai->toDateString()];
    }

    public function aktif(): bool
    {
        return $this->dari !== null || $this->sampai !== null;
    }

    /** Label untuk chip filter aktif dan judul laporan, mis. "01-11-2026 s.d. 30-11-2026". */
    public function label(): string
    {
        if ($this->cepat) {
            return self::PILIHAN_CEPAT[$this->cepat].' ('.$this->format($this->dari).' s.d. '.$this->format($this->sampai).')';
        }

        return match (true) {
            $this->dari && $this->sampai => $this->format($this->dari).' s.d. '.$this->format($this->sampai),
            (bool) $this->dari => 'Sejak '.$this->format($this->dari),
            (bool) $this->sampai => 'Sampai '.$this->format($this->sampai),
            default => 'Semua periode',
        };
    }

    private function format(?string $tanggal): string
    {
        return $tanggal ? Carbon::parse($tanggal)->format('d-m-Y') : '';
    }

    private static function tanggalSah(mixed $nilai): ?string
    {
        if (! is_string($nilai) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
            return null;
        }

        return checkdate((int) substr($nilai, 5, 2), (int) substr($nilai, 8, 2), (int) substr($nilai, 0, 4)) ? $nilai : null;
    }
}
