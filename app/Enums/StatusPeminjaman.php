<?php

namespace App\Enums;

use App\Enums\Concerns\PunyaTampilan;
use App\Enums\Concerns\PunyaTransisi;
use App\Enums\Concerns\StatusDenganTransisi;

/**
 * Status tersimpan peminjaman. "Terlambat" BUKAN status tersimpan, melainkan
 * keadaan turunan: status Dipinjam dan tanggal jatuh tempo sudah lewat.
 * Lihat Peminjaman::sedangTerlambat() dan Peminjaman::statusTampilan().
 */
enum StatusPeminjaman: string implements StatusDenganTransisi
{
    use PunyaTampilan, PunyaTransisi;

    case Diajukan = 'diajukan';
    case Disetujui = 'disetujui';
    case Dipinjam = 'dipinjam';
    case SudahDikembalikan = 'sudah_dikembalikan';
    case Ditolak = 'ditolak';

    public static function awal(): static
    {
        return self::Diajukan;
    }

    public function transisi(): array
    {
        return match ($this) {
            // DITETAPKAN: tanpa tahap persetujuan; Sarpras langsung menyerahkan aset.
            self::Diajukan => [self::Dipinjam, self::Ditolak],
            // Status lama (data sebelum perubahan alur) tetap bisa diserahkan.
            self::Disetujui => [self::Dipinjam],
            self::Dipinjam => [self::SudahDikembalikan],
            self::SudahDikembalikan, self::Ditolak => [],
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Diajukan',
            self::Disetujui => 'Disetujui',
            self::Dipinjam => 'Dipinjam',
            self::SudahDikembalikan => 'Sudah dikembalikan',
            self::Ditolak => 'Ditolak',
        };
    }

    public function ikon(): string
    {
        return match ($this) {
            self::Diajukan => 'paper-airplane',
            self::Disetujui => 'check-circle',
            self::Dipinjam => 'arrow-right-circle',
            self::SudahDikembalikan => 'arrow-uturn-left',
            self::Ditolak => 'x-circle',
        };
    }

    public function nada(): string
    {
        return match ($this) {
            self::Diajukan => 'informasi',
            self::Disetujui, self::Dipinjam => 'peringatan',
            self::SudahDikembalikan => 'berhasil',
            self::Ditolak => 'bahaya',
        };
    }

    /**
     * Status yang "memegang" aset: aset di peminjaman berstatus ini tidak boleh
     * masuk peminjaman lain pada rentang tanggal yang bertumpuk.
     *
     * @return array<int, self>
     */
    public static function aktif(): array
    {
        return [self::Diajukan, self::Disetujui, self::Dipinjam];
    }

    /** @return array<int, string> */
    public static function nilaiAktif(): array
    {
        return array_map(fn (self $s) => $s->value, self::aktif());
    }

    /** Tampilan keadaan turunan "Terlambat" (bukan status tersimpan). */
    public static function tampilanTerlambat(): array
    {
        return [
            'label' => 'Terlambat',
            'ikon' => 'exclamation-triangle',
            'nada' => 'bahaya',
        ];
    }
}
