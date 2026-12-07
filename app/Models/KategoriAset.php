<?php

namespace App\Models;

use App\Models\Concerns\BisaDicari;
use App\Models\Concerns\MencatatAktivitas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriAset extends Model
{
    use BisaDicari, HasFactory, MencatatAktivitas;

    protected $table = 'kategori_aset';

    protected array $kolomPencarian = ['kode', 'nama'];

    /** Nama kolom akun => label untuk pesan kesalahan jurnal. */
    public const KOLOM_AKUN = [
        'akun_aset_id' => 'akun aset tetap',
        'akun_akumulasi_id' => 'akun akumulasi penyusutan',
        'akun_beban_penyusutan_id' => 'akun beban penyusutan',
        'akun_beban_pemeliharaan_id' => 'akun beban pemeliharaan dan perbaikan',
        'akun_kerugian_penghapusan_id' => 'akun kerugian penghapusan aset',
    ];

    protected $fillable = [
        'kode',
        'nama',
        'umur_ekonomis_bulan',
        'disusutkan',
        'akun_aset_id',
        'akun_akumulasi_id',
        'akun_beban_penyusutan_id',
        'akun_beban_pemeliharaan_id',
        'akun_kerugian_penghapusan_id',
        'keterangan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'umur_ekonomis_bulan' => 'integer',
            'disusutkan' => 'boolean',
            'aktif' => 'boolean',
        ];
    }

    public function akunAset(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'akun_aset_id');
    }

    public function akunAkumulasi(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'akun_akumulasi_id');
    }

    public function akunBebanPenyusutan(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'akun_beban_penyusutan_id');
    }

    public function akunBebanPemeliharaan(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'akun_beban_pemeliharaan_id');
    }

    public function akunKerugianPenghapusan(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'akun_kerugian_penghapusan_id');
    }

    public function aset(): HasMany
    {
        return $this->hasMany(Aset::class);
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    /**
     * Daftar label akun yang belum diatur dari kolom yang diminta.
     *
     * @param  array<int, string>  $kolom  nama kolom dari KOLOM_AKUN
     * @return array<int, string>
     */
    public function akunBelumDiatur(array $kolom): array
    {
        $kurang = [];
        foreach ($kolom as $nama) {
            if (empty($this->getAttribute($nama))) {
                $kurang[] = self::KOLOM_AKUN[$nama] ?? $nama;
            }
        }

        return $kurang;
    }

    public function umurEkonomisTahun(): ?float
    {
        return $this->umur_ekonomis_bulan ? round($this->umur_ekonomis_bulan / 12, 1) : null;
    }
}
