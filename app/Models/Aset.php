<?php

namespace App\Models;

use App\Enums\AsalAset;
use App\Enums\JenisPeminjam;
use App\Enums\KondisiAset;
use App\Enums\StatusAset;
use App\Enums\StatusPeminjaman;
use App\Models\Concerns\BisaDicari;
use App\Models\Concerns\MemilikiStatus;
use App\Models\Concerns\MencatatAktivitas;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Aset tetap sekolah.
 *
 * Nilai buku = nilai_perolehan − akumulasi_penyusutan_awal − Σ penyusutan.nilai
 * dan tidak pernah turun di bawah nilai_residu.
 */
class Aset extends Model
{
    use BisaDicari, HasFactory, MemilikiStatus, MencatatAktivitas;

    protected $table = 'aset';

    /**
     * DITETAPKAN (dosen/sekolah): tanggal saldo awal tidak lagi diisi pengguna.
     * Untuk aset lama, sistem menetapkannya otomatis = akhir bulan sebelum aset dicatat,
     * atau akhir bulan perolehan bila aset diperoleh bulan ini. Akumulasi penyusutan awal
     * dibaca sebagai posisi per tanggal itu; penyusutan sistem dimulai bulan berikutnya.
     */
    protected static function booted(): void
    {
        static::saving(function (Aset $aset) {
            if ($aset->asal !== AsalAset::SaldoAwal || ! $aset->tanggal_perolehan) {
                return;
            }
            $minimal = $aset->tanggal_perolehan->copy()->endOfMonth()->startOfDay();
            if (! $aset->tanggal_saldo_awal) {
                $aset->tanggal_saldo_awal = self::tanggalSaldoAwalOtomatis($aset->tanggal_perolehan);
            } elseif ($aset->tanggal_saldo_awal->lt($minimal)) {
                // Tanggal perolehan diubah ke bulan yang lebih baru.
                $aset->tanggal_saldo_awal = $minimal;
            }
        });
    }

    /** Akhir bulan lalu, atau akhir bulan perolehan bila aset diperoleh bulan ini. */
    public static function tanggalSaldoAwalOtomatis(CarbonInterface|string $tanggalPerolehan): Carbon
    {
        $perolehan = Carbon::parse($tanggalPerolehan);
        $bulanLalu = now()->subMonthNoOverflow()->endOfMonth()->startOfDay();

        return $bulanLalu->max($perolehan->copy()->endOfMonth()->startOfDay());
    }

    /**
     * Akumulasi penyusutan aset lama dari bulan mulai penyusutan s.d. tanggal saldo awal
     * (metode garis lurus, sama dengan perhitungan bulanan sistem).
     */
    public static function hitungAkumulasiAwal(
        float|string $nilaiPerolehan,
        float|string|null $nilaiResidu,
        int $umurBulan,
        CarbonInterface|string $tanggalPerolehan,
        CarbonInterface|string $tanggalSaldoAwal,
    ): float {
        $tersusutkan = max(0.0, (float) $nilaiPerolehan - (float) $nilaiResidu);
        if ($umurBulan <= 0 || $tersusutkan <= 0) {
            return 0.0;
        }

        $mulai = Carbon::parse($tanggalPerolehan)->startOfMonth();
        if (config('passetra.penyusutan.mulai') === 'bulan_berikutnya') {
            $mulai->addMonth();
        }
        $sampai = Carbon::parse($tanggalSaldoAwal)->startOfMonth();
        $bulan = $sampai->lt($mulai) ? 0 : (int) $mulai->diffInMonths($sampai) + 1;
        $bulan = min($bulan, $umurBulan);

        $presisi = (int) config('passetra.penyusutan.presisi', 2);
        $perBulan = round($tersusutkan / $umurBulan, $presisi);

        return round(min($perBulan * $bulan, $tersusutkan), 2);
    }

    protected string $namaDataStatus = 'Aset';

    protected array $kolomPencarian = ['kode', 'nama', 'merek', 'nomor_seri'];

    protected $fillable = [
        'kode',
        'nama',
        'kategori_aset_id',
        'ruangan_id',
        'sumber_dana_id',
        'pengadaan_detail_id',
        'asal',
        'merek',
        'spesifikasi',
        'nomor_seri',
        'tanggal_perolehan',
        'nilai_perolehan',
        'nilai_residu',
        'kelompok_penyusutan',
        'umur_ekonomis_bulan',
        'akumulasi_penyusutan_awal',
        'tanggal_saldo_awal',
        'kondisi',
        'foto',
        'keterangan',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'asal' => AsalAset::class,
            'kondisi' => KondisiAset::class,
            'status' => StatusAset::class,
            'tanggal_perolehan' => 'date',
            'tanggal_saldo_awal' => 'date',
            'nilai_perolehan' => 'decimal:2',
            'nilai_residu' => 'decimal:2',
            'akumulasi_penyusutan_awal' => 'decimal:2',
            'umur_ekonomis_bulan' => 'integer',
            'kelompok_penyusutan' => \App\Enums\KelompokPenyusutan::class,
        ];
    }

    /* ------------------------------------------------------------------
     | Relasi
     * ------------------------------------------------------------------ */

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriAset::class, 'kategori_aset_id');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class);
    }

    public function sumberDana(): BelongsTo
    {
        return $this->belongsTo(SumberDana::class);
    }

    public function pengadaanDetail(): BelongsTo
    {
        return $this->belongsTo(PengadaanDetail::class);
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function peminjamanDetail(): HasMany
    {
        return $this->hasMany(PeminjamanDetail::class);
    }

    public function peminjaman(): BelongsToMany
    {
        return $this->belongsToMany(Peminjaman::class, 'peminjaman_detail')
            ->withPivot(['id', 'kondisi_saat_pinjam', 'kondisi_saat_kembali', 'catatan'])
            ->withTimestamps();
    }

    public function perbaikan(): HasMany
    {
        return $this->hasMany(Perbaikan::class);
    }

    public function penyusutan(): HasMany
    {
        return $this->hasMany(Penyusutan::class);
    }

    public function penyusutanTerakhir(): HasOne
    {
        return $this->hasOne(Penyusutan::class)->ofMany('periode', 'max');
    }

    public function rekomendasiPenghapusan(): HasMany
    {
        return $this->hasMany(RekomendasiPenghapusan::class);
    }

    public function rekomendasiTerakhir(): HasOne
    {
        return $this->hasOne(RekomendasiPenghapusan::class)->latestOfMany();
    }

    public function penghapusan(): HasMany
    {
        return $this->hasMany(Penghapusan::class);
    }

    /* ------------------------------------------------------------------
     | Scope
     * ------------------------------------------------------------------ */

    public function scopeTersedia(Builder $query): Builder
    {
        return $query->where('status', StatusAset::Tersedia->value);
    }

    public function scopeStatus(Builder $query, StatusAset|string|null $status): Builder
    {
        if ($status === null || $status === '') {
            return $query;
        }

        return $query->where('status', $status instanceof StatusAset ? $status->value : $status);
    }

    public function scopeBelumDihapus(Builder $query): Builder
    {
        return $query->where('status', '!=', StatusAset::Dihapus->value);
    }

    public function scopeDiKategori(Builder $query, ?int $kategoriId): Builder
    {
        return $kategoriId ? $query->where('kategori_aset_id', $kategoriId) : $query;
    }

    public function scopeDiRuangan(Builder $query, ?int $ruanganId): Builder
    {
        return $ruanganId ? $query->where('ruangan_id', $ruanganId) : $query;
    }

    public function scopeKondisi(Builder $query, KondisiAset|string|null $kondisi): Builder
    {
        if ($kondisi === null || $kondisi === '') {
            return $query;
        }

        return $query->where('kondisi', $kondisi instanceof KondisiAset ? $kondisi->value : $kondisi);
    }

    /** Aset yang kategorinya disusutkan dan belum dihapus. */
    public function scopeDapatDisusutkan(Builder $query): Builder
    {
        return $query->belumDihapus()
            ->where('umur_ekonomis_bulan', '>', 0)
            ->whereHas('kategori', fn (Builder $q) => $q->where('disusutkan', true));
    }

    /** Aset yang tidak sedang terikat peminjaman aktif pada rentang tanggal tersebut. */
    public function scopeBebasPadaRentang(Builder $query, string $mulai, string $selesai, ?int $kecualiPeminjamanId = null): Builder
    {
        return $query->whereDoesntHave('peminjaman', function (Builder $q) use ($mulai, $selesai, $kecualiPeminjamanId) {
            $q->whereIn('peminjaman.status', StatusPeminjaman::nilaiAktif())
                ->where('peminjaman.tanggal_pinjam', '<=', $selesai)
                ->where('peminjaman.tanggal_jatuh_tempo', '>=', $mulai);

            if ($kecualiPeminjamanId) {
                $q->where('peminjaman.id', '!=', $kecualiPeminjamanId);
            }
        });
    }

    /**
     * Aset yang boleh dipinjam oleh jenis peminjam tertentu.
     * DITETAPKAN SEKOLAH: siswa boleh meminjam semua kategori (config kosong = semua boleh).
     */
    public function scopeBolehDipinjam(Builder $query, JenisPeminjam $jenis): Builder
    {
        $query->belumDihapus()->whereIn('status', [StatusAset::Tersedia->value]);

        $kodeKategori = config('passetra.peminjaman.kategori_boleh_dipinjam_siswa', []);
        if ($jenis === JenisPeminjam::Siswa && $kodeKategori !== []) {
            $query->whereHas('kategori', fn (Builder $q) => $q->whereIn('kode', $kodeKategori));
        }

        return $query;
    }

    /**
     * Kolom nilai (kategori, tanggal, nilai perolehan/residu, umur, akumulasi
     * awal) hanya boleh diubah — dan aset hanya boleh dihapus dari master data —
     * bila aset lama (saldo awal) yang belum pernah dipakai transaksi apa pun.
     */
    public function nilaiBolehDiubah(): bool
    {
        return $this->asal === AsalAset::SaldoAwal
            && ! $this->penyusutan()->exists()
            && ! $this->peminjamanDetail()->exists()
            && ! $this->perbaikan()->exists()
            && ! $this->penghapusan()->exists()
            && ! $this->rekomendasiPenghapusan()->exists();
    }

    /* ------------------------------------------------------------------
     | Perhitungan nilai
     * ------------------------------------------------------------------ */

    /** Nilai yang dapat disusutkan = nilai perolehan − nilai residu. */
    public function nilaiTersusutkan(): float
    {
        return round((float) $this->nilai_perolehan - (float) $this->nilai_residu, 2);
    }

    /** Beban penyusutan garis lurus per bulan (sebelum dibatasi sisa). */
    public function penyusutanPerBulan(): float
    {
        if ($this->umur_ekonomis_bulan <= 0) {
            return 0.0;
        }

        $presisi = (int) config('passetra.penyusutan.presisi', 2);

        return round($this->nilaiTersusutkan() / $this->umur_ekonomis_bulan, $presisi);
    }

    /**
     * Total penyusutan yang dicatat sistem (tidak termasuk akumulasi awal).
     * Bila $sampaiPeriode diisi (YYYY-MM), hanya menjumlah sampai periode itu.
     * Memakai nilai withSum('penyusutan', 'nilai') bila sudah dimuat.
     */
    public function totalPenyusutanSistem(?string $sampaiPeriode = null): float
    {
        if ($sampaiPeriode === null && array_key_exists('penyusutan_sum_nilai', $this->attributes)) {
            return round((float) $this->attributes['penyusutan_sum_nilai'], 2);
        }

        $query = $this->penyusutan();
        if ($sampaiPeriode !== null) {
            $query->where('periode', '<=', $sampaiPeriode);
        }

        return round((float) $query->sum('nilai'), 2);
    }

    public function akumulasiPenyusutan(?string $sampaiPeriode = null): float
    {
        return round((float) $this->akumulasi_penyusutan_awal + $this->totalPenyusutanSistem($sampaiPeriode), 2);
    }

    public function nilaiBuku(?string $sampaiPeriode = null): float
    {
        return round((float) $this->nilai_perolehan - $this->akumulasiPenyusutan($sampaiPeriode), 2);
    }

    /** Sisa yang masih boleh disusutkan agar nilai buku tidak di bawah nilai residu. */
    public function sisaDapatDisusutkan(?string $sampaiPeriode = null): float
    {
        return max(0.0, round($this->nilaiBuku($sampaiPeriode) - (float) $this->nilai_residu, 2));
    }

    public function sudahDisusutkanPenuh(): bool
    {
        return $this->sisaDapatDisusutkan() <= 0.0;
    }

    /**
     * Periode (YYYY-MM) pertama yang disusutkan sistem.
     * - Aset lama: bulan setelah tanggal_saldo_awal (bila diisi).
     * - Lainnya: bulan perolehan atau bulan berikutnya sesuai config.
     */
    public function periodeMulaiPenyusutan(): string
    {
        if ($this->asal === AsalAset::SaldoAwal && $this->tanggal_saldo_awal) {
            return $this->tanggal_saldo_awal->copy()->startOfMonth()->addMonth()->format('Y-m');
        }

        $mulai = $this->tanggal_perolehan->copy()->startOfMonth();
        if (config('passetra.penyusutan.mulai') === 'bulan_berikutnya') {
            $mulai->addMonth();
        }

        return $mulai->format('Y-m');
    }

    /** Umur aset dalam bulan penuh sampai tanggal tertentu (default hari ini). */
    public function umurBulan(?CarbonInterface $per = null): int
    {
        $per = $per ? Carbon::instance($per) : Carbon::today();

        return max(0, (int) $this->tanggal_perolehan->copy()->startOfMonth()->diffInMonths($per->copy()->startOfMonth()));
    }

    /** Total biaya perbaikan yang sudah selesai. */
    public function totalBiayaPerbaikan(): float
    {
        return round((float) $this->perbaikan()
            ->where('status', \App\Enums\StatusPerbaikan::SelesaiDiperbaiki->value)
            ->sum('biaya'), 2);
    }

    /** Jumlah peminjaman (yang benar-benar diserahkan) dalam N bulan terakhir. */
    public function frekuensiPeminjaman(int $bulanTerakhir): int
    {
        $sejak = Carbon::today()->subMonths($bulanTerakhir);

        return $this->peminjaman()
            ->whereIn('peminjaman.status', [StatusPeminjaman::Dipinjam->value, StatusPeminjaman::SudahDikembalikan->value])
            ->where('peminjaman.tanggal_pinjam', '>=', $sejak->toDateString())
            ->count();
    }

    /** Teks "kode — nama" untuk pilihan dan laporan. */
    public function getLabelAttribute(): string
    {
        return $this->kode.' — '.$this->nama;
    }
}
