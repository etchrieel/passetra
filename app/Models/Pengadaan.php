<?php

namespace App\Models;

use App\Enums\JenisJurnal;
use App\Enums\StatusPengadaan;
use App\Models\Concerns\BisaDicari;
use App\Models\Concerns\MemilikiStatus;
use App\Models\Concerns\MencatatAktivitas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Pengadaan: Draf → Diajukan → Disetujui → Barang diterima → Sudah dibayar
 * (atau Ditolak). Status hanya diubah melalui transisiKe().
 */
class Pengadaan extends Model
{
    use BisaDicari, HasFactory, MemilikiStatus, MencatatAktivitas;

    protected $table = 'pengadaan';

    protected string $namaDataStatus = 'Pengadaan';

    protected array $kolomPencarian = ['nomor', 'unit_pemohon', 'keperluan', 'nama_penyedia'];

    protected $fillable = [
        'nomor',
        'tanggal',
        'unit_pemohon',
        'keperluan',
        'sumber_dana_id',
        'nama_penyedia',
        'total',
        'catatan',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusPengadaan::class,
            'tanggal' => 'date',
            'tanggal_diterima' => 'date',
            'tanggal_dibayar' => 'date',
            'total' => 'decimal:2',
            'diajukan_at' => 'datetime',
            'disetujui_at' => 'datetime',
            'ditolak_at' => 'datetime',
        ];
    }

    public function sumberDana(): BelongsTo
    {
        return $this->belongsTo(SumberDana::class);
    }

    public function detail(): HasMany
    {
        return $this->hasMany(PengadaanDetail::class)->orderBy('urutan')->orderBy('id');
    }

    public function aset(): HasManyThrough
    {
        return $this->hasManyThrough(Aset::class, PengadaanDetail::class);
    }

    public function jurnal(): MorphOne
    {
        return $this->morphOne(Jurnal::class, 'sumber')->where('jenis', JenisJurnal::Pengadaan->value);
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function disetujuiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function ditolakOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditolak_oleh');
    }

    public function diterimaOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterima_oleh');
    }

    public function dibayarOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibayar_oleh');
    }

    public function scopeStatus(Builder $query, StatusPengadaan|string|null $status): Builder
    {
        if ($status === null || $status === '') {
            return $query;
        }

        return $query->where('status', $status instanceof StatusPengadaan ? $status->value : $status);
    }

    public function scopePeriode(Builder $query, ?string $dari, ?string $sampai): Builder
    {
        return $query
            ->when($dari, fn (Builder $q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn (Builder $q) => $q->whereDate('tanggal', '<=', $sampai));
    }

    public function scopeMenungguPersetujuan(Builder $query): Builder
    {
        return $query->where('status', StatusPengadaan::Diajukan->value);
    }

    /** Total dihitung ulang dari baris barang (tidak menyimpan). */
    public function hitungTotal(): float
    {
        $detail = $this->relationLoaded('detail') ? $this->detail : $this->detail()->get();

        return round((float) $detail->sum(fn (PengadaanDetail $d) => (float) $d->subtotal), 2);
    }

    public function bolehDiubah(): bool
    {
        return $this->status->bolehDiubah();
    }

    public function bolehDihapus(): bool
    {
        return $this->status->bolehDihapus();
    }
}
