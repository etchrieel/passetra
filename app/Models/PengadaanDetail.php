<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Baris barang pengadaan.
 *
 * DITETAPKAN SEKOLAH: barang yang berbeda dicatat di baris berbeda; barang
 * yang sama cukup satu baris dengan isian `jumlah` (quantity) lebih dari 1.
 *
 * ASUMSI: saat barang diterima, setiap unit pada `jumlah` tetap menjadi satu
 * aset dengan kode sendiri, agar tiap unit bisa dipinjam, diperbaiki,
 * disusutkan, dan dihapus sendiri-sendiri.
 */
class PengadaanDetail extends Model
{
    use HasFactory;

    protected $table = 'pengadaan_detail';

    protected $fillable = [
        'pengadaan_id',
        'kategori_aset_id',
        'ruangan_id',
        'nama_barang',
        'merek',
        'spesifikasi',
        'jumlah',
        'harga_satuan',
        'subtotal',
        'umur_ekonomis_bulan',
        'nilai_residu_satuan',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'harga_satuan' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'nilai_residu_satuan' => 'decimal:2',
            'umur_ekonomis_bulan' => 'integer',
            'urutan' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Subtotal selalu dihitung ulang dari jumlah × harga satuan.
        static::saving(function (self $detail) {
            $detail->subtotal = round((int) $detail->jumlah * (float) $detail->harga_satuan, 2);
        });
    }

    public function pengadaan(): BelongsTo
    {
        return $this->belongsTo(Pengadaan::class);
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriAset::class, 'kategori_aset_id');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class);
    }

    public function aset(): HasMany
    {
        return $this->hasMany(Aset::class);
    }

    /** Umur ekonomis efektif: isian baris, atau default kategori. */
    public function umurEkonomisEfektif(): ?int
    {
        return $this->umur_ekonomis_bulan ?: $this->kategori?->umur_ekonomis_bulan;
    }
}
