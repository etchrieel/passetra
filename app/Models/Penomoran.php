<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pencacah nomor urut per (jenis, kunci). Hanya diakses melalui
 * PenomoranService yang mengunci baris dengan lockForUpdate().
 */
class Penomoran extends Model
{
    protected $table = 'penomoran';

    protected $fillable = [
        'jenis',
        'kunci',
        'nomor_terakhir',
    ];

    protected function casts(): array
    {
        return [
            'nomor_terakhir' => 'integer',
        ];
    }
}
