<?php

namespace App\Models;

use App\Enums\JenisJurnal;
use App\Enums\KondisiAset;
use App\Enums\StatusAset;
use App\Enums\StatusPerbaikan;
use App\Models\Concerns\BisaDicari;
use App\Models\Concerns\MemilikiStatus;
use App\Models\Concerns\MencatatAktivitas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Perbaikan: Dilaporkan → Dikirim ke teknisi → Selesai diperbaiki /
 * Tidak dapat diperbaiki. Biaya > 0 membentuk jurnal otomatis.
 */
class Perbaikan extends Model
{
    use BisaDicari, HasFactory, MemilikiStatus, MencatatAktivitas;

    protected $table = 'perbaikan';

    protected string $namaDataStatus = 'Perbaikan';

    protected array $kolomPencarian = ['nomor', 'keluhan', 'nama_teknisi', 'pelapor'];

    protected $fillable = [
        'nomor',
        'aset_id',
        'tanggal_lapor',
        'pelapor',
        'keluhan',
        'nama_teknisi',
        'tanggal_kirim',
        'tanggal_selesai',
        'biaya',
        'sumber_dana_id',
        'hasil',
        'kondisi_setelah',
        'status_aset_sebelum',
        'dibuat_oleh',
        'diselesaikan_oleh',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusPerbaikan::class,
            'kondisi_setelah' => KondisiAset::class,
            'status_aset_sebelum' => StatusAset::class,
            'tanggal_lapor' => 'date',
            'tanggal_kirim' => 'date',
            'tanggal_selesai' => 'date',
            'biaya' => 'decimal:2',
        ];
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class);
    }

    public function sumberDana(): BelongsTo
    {
        return $this->belongsTo(SumberDana::class);
    }

    public function jurnal(): MorphOne
    {
        return $this->morphOne(Jurnal::class, 'sumber')->where('jenis', JenisJurnal::Perbaikan->value);
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function diselesaikanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diselesaikan_oleh');
    }

    public function scopeStatus(Builder $query, StatusPerbaikan|string|null $status): Builder
    {
        if ($status === null || $status === '') {
            return $query;
        }

        return $query->where('status', $status instanceof StatusPerbaikan ? $status->value : $status);
    }

    public function scopeBerjalan(Builder $query): Builder
    {
        return $query->whereIn('status', array_map(fn ($s) => $s->value, StatusPerbaikan::berjalan()));
    }

    public function scopePeriode(Builder $query, ?string $dari, ?string $sampai): Builder
    {
        return $query
            ->when($dari, fn (Builder $q) => $q->whereDate('tanggal_lapor', '>=', $dari))
            ->when($sampai, fn (Builder $q) => $q->whereDate('tanggal_lapor', '<=', $sampai));
    }

    public function perluJurnal(): bool
    {
        return (float) $this->biaya > 0;
    }
}
