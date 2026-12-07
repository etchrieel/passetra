<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Menyusun "chip filter aktif" untuk halaman daftar. Setiap chip punya
 * label yang terbaca ("Status: Draf") dan URL untuk menghapus filter itu saja.
 */
final class FilterAktif
{
    /**
     * @param  array<string, array{0: string, 1?: array<string|int, string>|callable|null}>  $definisi
     *         nama query => [label, pilihan nilai→teks (opsional) atau callable(nilai): teks]
     * @return array<int, array{label: string, hapus: string}>
     */
    public static function chip(Request $request, array $definisi, ?FilterPeriode $periode = null): array
    {
        $chip = [];

        foreach ($definisi as $kunci => $def) {
            $nilai = $request->query($kunci);
            if ($nilai === null || $nilai === '') {
                continue;
            }

            $label = $def[0];
            $pilihan = $def[1] ?? null;
            $teks = match (true) {
                is_callable($pilihan) => $pilihan($nilai),
                is_array($pilihan) => $pilihan[$nilai] ?? $nilai,
                default => $nilai,
            };

            $chip[] = [
                'label' => "{$label}: {$teks}",
                'hapus' => $request->fullUrlWithQuery([$kunci => null, 'page' => null]),
            ];
        }

        if ($periode?->aktif()) {
            $chip[] = [
                'label' => 'Periode: '.$periode->label(),
                'hapus' => $request->fullUrlWithQuery(['dari' => null, 'sampai' => null, 'periode_cepat' => null, 'page' => null]),
            ];
        }

        return $chip;
    }
}
