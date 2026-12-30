<?php

namespace App\Models;

use App\Enums\JenisJurnal;
use App\Models\Concerns\MencatatAktivitas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Penyusutan garis lurus satu aset untuk satu periode (YYYY-MM).
 * Unique (aset_id, periode): satu periode tidak dapat disusutkan dua kali.
 */
class Penyusutan extends Model
{
    use HasFactory, MencatatAktivitas;

    protected $table = 'penyusutan';

    protected $fillable = [
        'aset_id',
        'periode',
        'tanggal',
        'nilai',
        'akumulasi_sebelum',
        'akumulasi_sesudah',
        'nilai_buku_sesudah',
        'dijalankan_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'nilai' => 'decimal:2',
            'akumulasi_sebelum' => 'decimal:2',
            'akumulasi_sesudah' => 'decimal:2',
            'nilai_buku_sesudah' => 'decimal:2',
        ];
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class);
    }

    public function dijalankanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dijalankan_oleh');
    }

    public function jurnal(): MorphOne
    {
        return $this->morphOne(Jurnal::class, 'sumber')->where('jenis', JenisJurnal::Penyusutan->value);
    }

    public function scopePeriode(Builder $query, string $periode): Builder
    {
        return $query->where('periode', $periode);
    }

    /** Semua penyusutan satu tahun: baris tahunan + baris bulanan lama (YYYY-MM) tahun itu. */
    public function scopeTahun(Builder $query, string $tahun): Builder
    {
        return $query->where(fn (Builder $q) => $q->where('periode', $tahun)->orWhere('periode', 'like', $tahun.'-%'));
    }

/** Penyusutan yang dicatat (kolom tanggal) dalam rentang tanggal. */
    public function scopeAntaraTanggal(Builder $query, ?string $dari, ?string $sampai): Builder
    {
        return $query
            ->when($dari, fn (Builder $q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn (Builder $q) => $q->whereDate('tanggal', '<=', $sampai));
    }

    /** Periode penyusutan yang dapat dijalankan: tahun 4 angka, mis. 2026. */
    public static function periodeSah(string $periode): bool
    {
        return (bool) preg_match('/^\d{4}$/', $periode);
    }
}
