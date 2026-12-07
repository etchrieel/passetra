<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Scope pencarian teks sederhana untuk halaman daftar.
 * Model pemakai mengisi properti $kolomPencarian.
 */
trait BisaDicari
{
    public function scopeCari(Builder $query, ?string $kata): Builder
    {
        $kata = trim((string) $kata);
        if ($kata === '') {
            return $query;
        }

        $kolom = $this->kolomPencarian ?? ['nama'];

        return $query->where(function (Builder $q) use ($kolom, $kata) {
            foreach ($kolom as $nama) {
                $q->orWhere($nama, 'like', '%'.$kata.'%');
            }
        });
    }
}
