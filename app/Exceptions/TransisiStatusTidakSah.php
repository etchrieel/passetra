<?php

namespace App\Exceptions;

use App\Enums\Concerns\StatusDenganTransisi;
use DomainException;

/**
 * Dilempar saat perubahan status tidak sesuai alur state machine.
 * Pesannya aman ditampilkan langsung ke pengguna (memuat penyebab dan
 * status tujuan yang diperbolehkan).
 */
class TransisiStatusTidakSah extends DomainException
{
    public static function dari(string $namaData, StatusDenganTransisi $asal, StatusDenganTransisi $tujuan): self
    {
        $sah = $asal->labelTransisi();

        $saran = $sah === []
            ? "Status \"{$asal->label()}\" adalah status akhir dan tidak dapat diubah lagi."
            : 'Dari status "'.$asal->label().'" hanya boleh diubah menjadi: '.implode(', ', $sah).'.';

        return new self(
            "{$namaData} tidak dapat diubah dari \"{$asal->label()}\" menjadi \"{$tujuan->label()}\". {$saran}"
        );
    }

    public static function ubahLangsung(string $kelas): self
    {
        return new self(
            "Status {$kelas} tidak boleh diubah langsung. Gunakan method transisiKe() agar alur status tervalidasi."
        );
    }
}
