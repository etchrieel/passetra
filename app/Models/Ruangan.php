<?php

namespace App\Models;

use App\Models\Concerns\BisaDicari;
use App\Models\Concerns\MencatatAktivitas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ruangan extends Model
{
    use BisaDicari, HasFactory, MencatatAktivitas;

    protected $table = 'ruangan';

    protected array $kolomPencarian = ['kode', 'nama', 'gedung'];

    protected $fillable = [
        'kode',
        'nama',
        'gedung',
        'lantai',
        'penanggung_jawab',
        'keterangan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    public function aset(): HasMany
    {
        return $this->hasMany(Aset::class);
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }
}
