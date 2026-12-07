<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Menyusun tab status berjumlah untuk halaman daftar (prototipe):
 * "Semua 342 · Tersedia 261 · Dipinjam 38 …". Filter lain di URL dipertahankan.
 */
final class TabStatus
{
    /**
     * @param  array<string, string>  $opsi  nilai => label
     * @param  callable(): Builder  $query  query dasar (tanpa filter status)
     * @param  callable(Builder, string): Builder|null  $terapkan  cara menerapkan nilai (default where kolom = nilai)
     * @return array<int, array{label: string, jumlah: int, url: string, aktif: bool}>
     */
    public static function buat(Request $request, string $param, array $opsi, callable $query, ?callable $terapkan = null, string $kolom = 'status'): array
    {
        $terapkan ??= fn (Builder $q, string $nilai) => $q->where($kolom, $nilai);
        $kini = (string) $request->query($param, '');

        $tab = [[
            'label' => 'Semua',
            'jumlah' => $query()->count(),
            'url' => $request->fullUrlWithQuery([$param => null, 'page' => null]),
            'aktif' => $kini === '',
        ]];

        foreach ($opsi as $nilai => $label) {
            $tab[] = [
                'label' => $label,
                'jumlah' => $terapkan($query(), (string) $nilai)->count(),
                'url' => $request->fullUrlWithQuery([$param => $nilai, 'page' => null]),
                'aktif' => $kini === (string) $nilai,
            ];
        }

        return $tab;
    }
}
