<?php

namespace App\Models;

use App\Models\Concerns\BisaDicari;
use App\Models\Concerns\MencatatAktivitas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Sumber dana.
 *
 * DITETAPKAN SEKOLAH: kolom `saldo` diisi dan diubah manual oleh Sarpras
 * melalui CRUD master data. Sistem TIDAK menghitung saldo dari transaksi
 * (pengadaan/perbaikan tidak mengurangi saldo secara otomatis). Saldo hanya
 * dipakai untuk menolak pengajuan pengadaan yang totalnya melebihi saldo.
 * Setiap perubahan saldo tercatat di log aktivitas (nilai lama & baru).
 */
class SumberDana extends Model
{
    use BisaDicari, HasFactory, MencatatAktivitas;

    protected $table = 'sumber_dana';

    protected array $kolomPencarian = ['kode', 'nama'];

    protected $fillable = [
        'kode',
        'nama',
        'akun_bank_id',
        'saldo',
        'keterangan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'saldo' => 'decimal:2',
            'aktif' => 'boolean',
        ];
    }

    public function akunBank(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'akun_bank_id');
    }

    public function pengadaan(): HasMany
    {
        return $this->hasMany(Pengadaan::class);
    }

    public function perbaikan(): HasMany
    {
        return $this->hasMany(Perbaikan::class);
    }

    public function aset(): HasMany
    {
        return $this->hasMany(Aset::class);
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    /** Saldo (isian manual) mencukupi nominal tertentu? Dibandingkan dalam sen. */
    public function cukupUntuk(float|string $nominal): bool
    {
        return (int) round((float) $this->saldo * 100) >= (int) round((float) $nominal * 100);
    }
}
