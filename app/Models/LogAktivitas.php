<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Jejak audit. Hanya ditambah; tidak ada updated_at.
 */
class LogAktivitas extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'log_aktivitas';

    protected $fillable = [
        'user_id',
        'aksi',
        'subjek_type',
        'subjek_id',
        'deskripsi',
        'data_lama',
        'data_baru',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'data_lama' => 'array',
            'data_baru' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subjek(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeAksi(Builder $query, ?string $aksi): Builder
    {
        return $aksi ? $query->where('aksi', $aksi) : $query;
    }

    public function scopePeriode(Builder $query, ?string $dari, ?string $sampai): Builder
    {
        return $query
            ->when($dari, fn (Builder $q) => $q->whereDate('created_at', '>=', $dari))
            ->when($sampai, fn (Builder $q) => $q->whereDate('created_at', '<=', $sampai));
    }

    /**
     * Catat satu aktivitas. Dipanggil oleh trait MencatatAktivitas dan service.
     *
     * @param  array<string, mixed>|null  $lama
     * @param  array<string, mixed>|null  $baru
     */
    public static function catat(
        string $aksi,
        ?Model $subjek,
        string $deskripsi,
        ?array $lama = null,
        ?array $baru = null,
    ): self {
        $request = app()->runningInConsole() ? null : request();

        return static::create([
            'user_id' => Auth::id(),
            'aksi' => $aksi,
            'subjek_type' => $subjek?->getMorphClass(),
            'subjek_id' => $subjek?->getKey(),
            'deskripsi' => Str::limit($deskripsi, 250),
            'data_lama' => $lama,
            'data_baru' => $baru,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 250, '') : null,
        ]);
    }
}
