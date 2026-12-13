<?php

namespace App\Models;

use App\Enums\SaldoNormal;
use App\Enums\TipeAkun;
use App\Models\Concerns\BisaDicari;
use App\Models\Concerns\MencatatAktivitas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bagan akun (Chart of Accounts).
 */
class Akun extends Model
{
    use BisaDicari, HasFactory, MencatatAktivitas;

    protected $table = 'akun';

    protected array $kolomPencarian = ['kode', 'nama'];

    protected $fillable = [
        'kode',
        'nama',
        'tipe',
        'saldo_normal',
        'keterangan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'tipe' => TipeAkun::class,
            'saldo_normal' => SaldoNormal::class,
            'aktif' => 'boolean',
        ];
    }

    public function jurnalDetail(): HasMany
    {
        return $this->hasMany(JurnalDetail::class);
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function scopeTipe(Builder $query, TipeAkun|string|null $tipe): Builder
    {
        if ($tipe === null || $tipe === '') {
            return $query;
        }

        return $query->where('tipe', $tipe instanceof TipeAkun ? $tipe->value : $tipe);
    }

    /** Akun yang cocok untuk kolom akun kategori aset (lihat KategoriAset::JENIS_AKUN). */
    public function scopeUntukKolomKategori(Builder $query, string $kolom): Builder
    {
        [$tipe, $saldoNormal] = KategoriAset::JENIS_AKUN[$kolom];

        return $query->where('tipe', $tipe->value)
            ->when($saldoNormal, fn (Builder $q) => $q->where('saldo_normal', $saldoNormal->value));
    }

    /** Teks "kode — nama" untuk pilihan dan laporan. */
    public function getLabelAttribute(): string
    {
        return $this->kode.' — '.$this->nama;
    }

    /** Akun sudah dipakai di jurnal → tidak boleh dihapus. */
    public function sudahDipakai(): bool
    {
        return $this->jurnalDetail()->exists();
    }
}
