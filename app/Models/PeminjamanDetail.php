<?php

namespace App\Models;

use App\Enums\KondisiAset;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PeminjamanDetail extends Model
{
    use HasFactory;

    protected $table = 'peminjaman_detail';

    protected $fillable = [
        'peminjaman_id',
        'aset_id',
        'kondisi_saat_pinjam',
        'kondisi_saat_kembali',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'kondisi_saat_pinjam' => KondisiAset::class,
            'kondisi_saat_kembali' => KondisiAset::class,
        ];
    }

    public function peminjaman(): BelongsTo
    {
        return $this->belongsTo(Peminjaman::class);
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class);
    }
}
