<?php

namespace App\Support;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Data kop surat & penanda tangan untuk dokumen cetak.
 * Identitas dari config('passetra.sekolah') (.env); logo opsional di
 * storage/app/public/<passetra.sekolah.logo>.
 */
final class Kop
{
    public static function namaSekolah(): string
    {
        return config('passetra.sekolah.nama') ?: 'SMA Pasundan 4 Bandung';
    }

    public static function alamat(): string
    {
        return collect([config('passetra.sekolah.alamat'), config('passetra.sekolah.telepon') ? 'Telp. '.config('passetra.sekolah.telepon') : null])
            ->filter()->implode(' · ');
    }

    public static function kota(): string
    {
        return config('passetra.sekolah.kota') ?: 'Bandung';
    }

    /** Logo sebagai data URI agar dapat dirender DomPDF tanpa akses jaringan; null bila belum ada. */
    public static function logoDataUri(): ?string
    {
        $path = config('passetra.sekolah.logo');
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $mime = Storage::disk('public')->mimeType($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode(Storage::disk('public')->get($path));
    }

    /**
     * Penanda tangan dokumen resmi.
     * ASUMSI: NIP/NIY penanda tangan belum disimpan di sistem; baris NIP dicetak kosong untuk diisi tangan.
     *
     * @return array{kepala_sekolah: ?string, sarpras: ?string}
     */
    public static function penandaTangan(): array
    {
        $nama = fn (Peran $p) => User::role($p->value)->where('aktif', true)->orderBy('id')->value('name');

        return [
            'kepala_sekolah' => $nama(Peran::KepalaSekolah),
            'sarpras' => $nama(Peran::Sarpras),
        ];
    }
}
