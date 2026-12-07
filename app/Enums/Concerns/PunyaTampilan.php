<?php

namespace App\Enums\Concerns;

/**
 * Bantuan tampilan untuk enum: label teks, nama ikon (Heroicons), dan nada
 * semantik. Status TIDAK PERNAH dibedakan oleh warna saja; komponen UI wajib
 * menampilkan label + ikon, sedangkan nada hanya memilih token warna:
 * 'berhasil' | 'peringatan' | 'bahaya' | 'informasi' | 'netral'.
 */
trait PunyaTampilan
{
    /** @return array<string, string> value => label, untuk pilihan filter/select */
    public static function pilihan(): array
    {
        $hasil = [];
        foreach (self::cases() as $case) {
            $hasil[$case->value] = $case->label();
        }

        return $hasil;
    }

    /** @return array<int, string> */
    public static function nilai(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }

    public function ikon(): string
    {
        return 'information-circle';
    }

    public function nada(): string
    {
        return 'netral';
    }

    /** @return array{label: string, ikon: string, nada: string} */
    public function tampilan(): array
    {
        return [
            'label' => $this->label(),
            'ikon' => $this->ikon(),
            'nada' => $this->nada(),
        ];
    }
}
