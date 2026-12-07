<?php

namespace App\Models;

use App\Enums\JenisPeminjam;
use App\Models\Concerns\BisaDicari;
use App\Models\Concerns\MencatatAktivitas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Peminjam aset: Siswa, Guru, atau Tenaga Kependidikan.
 * Bukan pengguna sistem; tidak memiliki akun.
 */
class Peminjam extends Model
{
    use BisaDicari, HasFactory, MencatatAktivitas;

    protected $table = 'peminjam';

    protected array $kolomPencarian = ['nomor_induk', 'nama', 'kelas', 'jabatan_atau_unit'];

    protected $fillable = [
        'jenis',
        'nomor_induk',
        'nama',
        'kelas',
        'jabatan_atau_unit',
        'no_hp',
        'keterangan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'jenis' => JenisPeminjam::class,
            'aktif' => 'boolean',
        ];
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(Peminjaman::class);
    }

    /** Peminjaman siswa yang menunjuk peminjam ini (guru) sebagai penanggung jawab. */
    public function peminjamanSebagaiPenanggungJawab(): HasMany
    {
        return $this->hasMany(Peminjaman::class, 'penanggung_jawab_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function scopeJenis(Builder $query, JenisPeminjam|string|null $jenis): Builder
    {
        if ($jenis === null || $jenis === '') {
            return $query;
        }

        return $query->where('jenis', $jenis instanceof JenisPeminjam ? $jenis->value : $jenis);
    }

    public function scopeSiswa(Builder $query): Builder
    {
        return $query->where('jenis', JenisPeminjam::Siswa->value);
    }

    public function scopeGuru(Builder $query): Builder
    {
        return $query->where('jenis', JenisPeminjam::Guru->value);
    }

    public function scopeTenagaKependidikan(Builder $query): Builder
    {
        return $query->where('jenis', JenisPeminjam::TenagaKependidikan->value);
    }

    /** Keterangan singkat: kelas untuk siswa, jabatan/unit untuk lainnya. */
    public function getKeteranganSingkatAttribute(): ?string
    {
        return $this->jenis === JenisPeminjam::Siswa ? $this->kelas : $this->jabatan_atau_unit;
    }

    /** Teks "nama (jenis – nomor induk)" untuk pilihan dan laporan. */
    public function getLabelAttribute(): string
    {
        return $this->nama.' ('.$this->jenis->label().' – '.$this->nomor_induk.')';
    }
}
