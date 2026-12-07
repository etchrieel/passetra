<?php

namespace App\Models;

use App\Enums\JenisJurnal;
use App\Enums\StatusJurnal;
use App\Models\Concerns\BisaDicari;
use App\Models\Concerns\MemilikiStatus;
use App\Models\Concerns\MencatatAktivitas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Jurnal umum. Dibentuk otomatis oleh JournalService di dalam DB::transaction
 * yang sama dengan transaksi sumbernya; wajib seimbang dan minimal 2 baris.
 *
 * DITETAPKAN SEKOLAH: bila akun kategori/sumber dana belum diatur, transaksi
 * sumber TETAP tersimpan dan jurnalnya disimpan berstatus Draf (baris tanpa
 * akun diberi keterangan akun_yang_dibutuhkan). Jurnal Draf tidak masuk
 * laporan akuntansi dan baru diposting setelah semua akun diatur.
 * "Gagal satu, batal semua" tetap berlaku untuk kegagalan lain (mis. tidak
 * seimbang atau kesalahan basis data).
 */
class Jurnal extends Model
{
    use BisaDicari, HasFactory, MemilikiStatus, MencatatAktivitas;

    protected $table = 'jurnal';

    protected string $namaDataStatus = 'Jurnal';

    protected array $kolomPencarian = ['nomor', 'nomor_sumber', 'keterangan'];

    protected $fillable = [
        'nomor',
        'tanggal',
        'jenis',
        'sumber_type',
        'sumber_id',
        'nomor_sumber',
        'keterangan',
        'total_debit',
        'total_kredit',
        'diposting_at',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusJurnal::class,
            'jenis' => JenisJurnal::class,
            'tanggal' => 'date',
            'total_debit' => 'decimal:2',
            'total_kredit' => 'decimal:2',
            'diposting_at' => 'datetime',
        ];
    }

    public function detail(): HasMany
    {
        return $this->hasMany(JurnalDetail::class)->orderBy('urutan')->orderBy('id');
    }

    public function sumber(): MorphTo
    {
        return $this->morphTo();
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function scopeJenis(Builder $query, JenisJurnal|string|null $jenis): Builder
    {
        if ($jenis === null || $jenis === '') {
            return $query;
        }

        return $query->where('jenis', $jenis instanceof JenisJurnal ? $jenis->value : $jenis);
    }

    public function scopeDiposting(Builder $query): Builder
    {
        return $query->where('status', StatusJurnal::Diposting->value);
    }

    public function scopePeriode(Builder $query, ?string $dari, ?string $sampai): Builder
    {
        return $query
            ->when($dari, fn (Builder $q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn (Builder $q) => $q->whereDate('tanggal', '<=', $sampai));
    }

    /** Σ debit = Σ kredit (dibandingkan dalam sen) dan minimal 2 baris. */
    public function seimbang(): bool
    {
        $detail = $this->relationLoaded('detail') ? $this->detail : $this->detail()->get();

        $debit = (int) round($detail->sum(fn (JurnalDetail $d) => (float) $d->debit) * 100);
        $kredit = (int) round($detail->sum(fn (JurnalDetail $d) => (float) $d->kredit) * 100);

        return $detail->count() >= 2 && $debit === $kredit && $debit > 0;
    }

    /** Semua baris sudah memiliki akun. */
    public function akunLengkap(): bool
    {
        $detail = $this->relationLoaded('detail') ? $this->detail : $this->detail()->get();

        return $detail->every(fn (JurnalDetail $d) => $d->akun_id !== null);
    }

    /** Syarat posting: seimbang, minimal 2 baris, dan semua akun terisi. */
    public function siapDiposting(): bool
    {
        return $this->seimbang() && $this->akunLengkap();
    }

    /** @return array<int, string> daftar akun yang masih harus diatur */
    public function akunBelumDiatur(): array
    {
        $detail = $this->relationLoaded('detail') ? $this->detail : $this->detail()->get();

        return $detail->whereNull('akun_id')->pluck('akun_yang_dibutuhkan')->filter()->unique()->values()->all();
    }

    public function scopeDraf(Builder $query): Builder
    {
        return $query->where('status', StatusJurnal::Draf->value);
    }
}
