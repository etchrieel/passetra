<?php

namespace App\Models;

use App\Enums\JenisPeminjam;
use App\Enums\StatusPeminjaman;
use App\Models\Concerns\BisaDicari;
use App\Models\Concerns\MemilikiStatus;
use App\Models\Concerns\MencatatAktivitas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Peminjaman: Diajukan → Disetujui → Dipinjam → Sudah dikembalikan (atau Ditolak).
 * "Terlambat" adalah keadaan turunan, bukan status tersimpan.
 * Peminjaman tidak membentuk jurnal.
 */
class Peminjaman extends Model
{
    use BisaDicari, HasFactory, MemilikiStatus, MencatatAktivitas;

    protected $table = 'peminjaman';

    protected string $namaDataStatus = 'Peminjaman';

    protected array $kolomPencarian = ['nomor', 'keperluan'];

    protected $fillable = [
        'nomor',
        'tanggal_pengajuan',
        'peminjam_id',
        'penanggung_jawab_id',
        'keperluan',
        'tanggal_pinjam',
        'tanggal_jatuh_tempo',
        'catatan_pengembalian',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusPeminjaman::class,
            'tanggal_pengajuan' => 'date',
            'tanggal_pinjam' => 'date',
            'tanggal_jatuh_tempo' => 'date',
            'disetujui_at' => 'datetime',
            'ditolak_at' => 'datetime',
            'diserahkan_at' => 'datetime',
            'dikembalikan_at' => 'datetime',
        ];
    }

    /* ------------------------------------------------------------------
     | Relasi
     * ------------------------------------------------------------------ */

    public function peminjam(): BelongsTo
    {
        return $this->belongsTo(Peminjam::class);
    }

    public function penanggungJawab(): BelongsTo
    {
        return $this->belongsTo(Peminjam::class, 'penanggung_jawab_id');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(PeminjamanDetail::class);
    }

    public function aset(): BelongsToMany
    {
        return $this->belongsToMany(Aset::class, 'peminjaman_detail')
            ->withPivot(['id', 'kondisi_saat_pinjam', 'kondisi_saat_kembali', 'catatan'])
            ->withTimestamps();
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

    public function diserahkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diserahkan_oleh');
    }

    public function diterimaKembaliOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterima_kembali_oleh');
    }

    /* ------------------------------------------------------------------
     | Scope
     * ------------------------------------------------------------------ */

    public function scopeStatus(Builder $query, StatusPeminjaman|string|null $status): Builder
    {
        if ($status === null || $status === '') {
            return $query;
        }

        // Filter "terlambat" diperlakukan sebagai keadaan turunan.
        if ($status === 'terlambat') {
            return $query->terlambat();
        }

        return $query->where('status', $status instanceof StatusPeminjaman ? $status->value : $status);
    }

    /** Peminjaman yang masih memegang aset (Diajukan, Disetujui, Dipinjam). */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status', StatusPeminjaman::nilaiAktif());
    }

    /** Dipinjam dan sudah melewati tanggal jatuh tempo. */
    public function scopeTerlambat(Builder $query): Builder
    {
        return $query->where('status', StatusPeminjaman::Dipinjam->value)
            ->whereDate('tanggal_jatuh_tempo', '<', Carbon::today()->toDateString());
    }

    /** Peminjaman yang rentang tanggalnya bertumpuk dengan [$mulai, $selesai]. */
    public function scopeBertumpuk(Builder $query, string $mulai, string $selesai): Builder
    {
        return $query->whereDate('tanggal_pinjam', '<=', $selesai)
            ->whereDate('tanggal_jatuh_tempo', '>=', $mulai);
    }

    public function scopeUntukAset(Builder $query, int|array $asetId): Builder
    {
        return $query->whereHas('detail', fn (Builder $q) => $q->whereIn('aset_id', (array) $asetId));
    }

    public function scopeJenisPeminjam(Builder $query, JenisPeminjam|string|null $jenis): Builder
    {
        if ($jenis === null || $jenis === '') {
            return $query;
        }

        $nilai = $jenis instanceof JenisPeminjam ? $jenis->value : $jenis;

        return $query->whereHas('peminjam', fn (Builder $q) => $q->where('jenis', $nilai));
    }

    public function scopePeriode(Builder $query, ?string $dari, ?string $sampai): Builder
    {
        return $query
            ->when($dari, fn (Builder $q) => $q->whereDate('tanggal_pinjam', '>=', $dari))
            ->when($sampai, fn (Builder $q) => $q->whereDate('tanggal_pinjam', '<=', $sampai));
    }

    /** Pencarian juga mencakup nama/nomor induk peminjam. */
    public function scopeCariLengkap(Builder $query, ?string $kata): Builder
    {
        $kata = trim((string) $kata);
        if ($kata === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($kata) {
            $q->where('nomor', 'like', "%{$kata}%")
                ->orWhere('keperluan', 'like', "%{$kata}%")
                ->orWhereHas('peminjam', fn (Builder $p) => $p
                    ->where('nama', 'like', "%{$kata}%")
                    ->orWhere('nomor_induk', 'like', "%{$kata}%"));
        });
    }

    /* ------------------------------------------------------------------
     | Keadaan turunan
     * ------------------------------------------------------------------ */

    public function sedangTerlambat(): bool
    {
        return $this->status === StatusPeminjaman::Dipinjam
            && $this->tanggal_jatuh_tempo->lt(Carbon::today());
    }

    public function hariTerlambat(): int
    {
        return $this->sedangTerlambat()
            ? (int) $this->tanggal_jatuh_tempo->diffInDays(Carbon::today())
            : 0;
    }

    /**
     * Tampilan status untuk UI: "Terlambat" menggantikan "Dipinjam" bila lewat
     * jatuh tempo. Selalu berisi label + ikon (tidak hanya warna).
     *
     * @return array{label: string, ikon: string, nada: string}
     */
    public function statusTampilan(): array
    {
        return $this->sedangTerlambat()
            ? StatusPeminjaman::tampilanTerlambat()
            : $this->status->tampilan();
    }

    public function lamaPinjamHari(): int
    {
        return (int) $this->tanggal_pinjam->diffInDays($this->tanggal_jatuh_tempo) + 1;
    }
}
