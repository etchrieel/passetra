<?php

namespace App\Models;

use App\Enums\JenisJurnal;
use App\Enums\StatusPenghapusan;
use App\Models\Concerns\BisaDicari;
use App\Models\Concerns\MemilikiStatus;
use App\Models\Concerns\MencatatAktivitas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Penghapusan aset: Diusulkan (Sarpras) → Disetujui / Ditolak (Kepala Sekolah).
 * Jurnal penghapusan dibentuk otomatis saat disetujui.
 */
class Penghapusan extends Model
{
    use BisaDicari, HasFactory, MemilikiStatus, MencatatAktivitas;

    protected $table = 'penghapusan';

    protected string $namaDataStatus = 'Penghapusan';

    protected array $kolomPencarian = ['nomor', 'alasan'];

    protected $fillable = [
        'nomor',
        'aset_id',
        'rekomendasi_penghapusan_id',
        'tanggal_usul',
        'alasan',
        'diusulkan_oleh',
        'catatan_keputusan',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusPenghapusan::class,
            'tanggal_usul' => 'date',
            'tanggal_penghapusan' => 'date',
            'nilai_perolehan' => 'decimal:2',
            'akumulasi_penyusutan' => 'decimal:2',
            'nilai_buku' => 'decimal:2',
            'disetujui_at' => 'datetime',
            'ditolak_at' => 'datetime',
        ];
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class);
    }

    public function rekomendasi(): BelongsTo
    {
        return $this->belongsTo(RekomendasiPenghapusan::class, 'rekomendasi_penghapusan_id');
    }

    public function jurnal(): MorphOne
    {
        return $this->morphOne(Jurnal::class, 'sumber')->where('jenis', JenisJurnal::Penghapusan->value);
    }

    public function diusulkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diusulkan_oleh');
    }

    public function disetujuiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function ditolakOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditolak_oleh');
    }

    public function scopeStatus(Builder $query, StatusPenghapusan|string|null $status): Builder
    {
        if ($status === null || $status === '') {
            return $query;
        }

        return $query->where('status', $status instanceof StatusPenghapusan ? $status->value : $status);
    }

    public function scopeMenungguPersetujuan(Builder $query): Builder
    {
        return $query->where('status', StatusPenghapusan::Diusulkan->value);
    }

    public function scopePeriode(Builder $query, ?string $dari, ?string $sampai): Builder
    {
        return $query
            ->when($dari, fn (Builder $q) => $q->whereDate('tanggal_usul', '>=', $dari))
            ->when($sampai, fn (Builder $q) => $q->whereDate('tanggal_usul', '<=', $sampai));
    }
}
