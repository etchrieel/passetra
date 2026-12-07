<?php

namespace App\Models;

use App\Enums\HasilRekomendasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Hasil penilai berbobot deterministik (bukan model ML, bukan layanan AI
 * eksternal). Hanya saran untuk Kepala Sekolah.
 *
 * Struktur rincian (per faktor):
 *   [
 *     'kondisi' => [
 *        'label' => 'Kondisi fisik',
 *        'nilai_mentah' => 'Rusak berat',
 *        'skor' => 100.0,          // 0–100
 *        'bobot' => 30,            // persen
 *        'kontribusi' => 30.0,     // skor × bobot / 100
 *        'penjelasan' => 'Kondisi aset tercatat rusak berat.',
 *     ],
 *     ...
 *   ]
 */
class RekomendasiPenghapusan extends Model
{
    use HasFactory;

    protected $table = 'rekomendasi_penghapusan';

    protected $fillable = [
        'aset_id',
        'skor',
        'hasil',
        'rincian',
        'alasan',
        'konfigurasi',
        'dihitung_oleh',
    ];

    protected function casts(): array
    {
        return [
            'skor' => 'decimal:2',
            'hasil' => HasilRekomendasi::class,
            'rincian' => 'array',
            'konfigurasi' => 'array',
        ];
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class);
    }

    public function dihitungOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dihitung_oleh');
    }

    public function penghapusan(): HasMany
    {
        return $this->hasMany(Penghapusan::class);
    }

    public function scopeHasil(Builder $query, HasilRekomendasi|string|null $hasil): Builder
    {
        if ($hasil === null || $hasil === '') {
            return $query;
        }

        return $query->where('hasil', $hasil instanceof HasilRekomendasi ? $hasil->value : $hasil);
    }

    public function scopeSkorMinimal(Builder $query, ?float $skor): Builder
    {
        return $skor === null ? $query : $query->where('skor', '>=', $skor);
    }
}
