<?php

namespace Tests\Feature;

use App\Enums\AsalAset;
use App\Enums\JenisPeminjam;
use App\Models\Aset;
use App\Models\Peminjam;
use App\Services\Impor\ImporAsetLamaService;
use App\Services\Impor\ImporPeminjamService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\Concerns\SiapkanDataUji;
use Tests\TestCase;

class ImporTest extends TestCase
{
    use RefreshDatabase, SiapkanDataUji;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataUji();
    }

    /** @param  array<int, array<string, mixed>>  $baris */
    private function koleksi(array $baris): Collection
    {
        return collect($baris)->map(fn ($b) => collect($b));
    }

    public function test_impor_peminjam_tiga_jenis_dan_idempotent(): void
    {
        $service = app(ImporPeminjamService::class);
        $baris = $this->koleksi([
            ['jenis' => 'Siswa', 'nomor_induk' => '0012345678', 'nama' => 'Siswa Fiktif', 'kelas' => 'X A'],
            ['jenis' => 'guru', 'nomor_induk' => '1987', 'nama' => 'Guru Fiktif', 'jabatan_atau_unit' => 'Wali Kelas'],
            ['jenis' => 'Tenaga Kependidikan', 'nomor_induk' => '2001', 'nama' => 'Tendik Fiktif', 'aktif' => 'ya'],
        ]);

        $hasil = $service->proses($baris);
        $this->assertTrue($hasil->berhasil(), implode("\n", $hasil->galat));
        $this->assertSame(3, $hasil->dibuat);
        $this->assertSame(1, Peminjam::query()->tenagaKependidikan()->count());
        $this->assertSame('0012345678', Peminjam::query()->siswa()->sole()->nomor_induk);

        $ulang = $service->proses($baris);
        $this->assertSame(0, $ulang->dibuat);
        $this->assertSame(3, $ulang->diperbarui);
        $this->assertSame(3, Peminjam::query()->count());
    }

    public function test_impor_peminjam_dibatalkan_seluruhnya_bila_ada_galat(): void
    {
        $hasil = app(ImporPeminjamService::class)->proses($this->koleksi([
            ['jenis' => 'guru', 'nomor_induk' => '1', 'nama' => 'Guru Fiktif'],
            ['jenis' => 'siswa', 'nomor_induk' => '2', 'nama' => 'Siswa Tanpa Kelas'],
        ]));

        $this->assertFalse($hasil->berhasil());
        $this->assertStringStartsWith('Baris 3:', $hasil->galat[0]);
        $this->assertStringContainsString('kelas wajib diisi untuk siswa', $hasil->galat[0]);
        $this->assertSame(0, Peminjam::query()->count());
    }

    public function test_impor_aset_lama_dengan_kode_otomatis(): void
    {
        $hasil = app(ImporAsetLamaService::class)->proses($this->koleksi([
            [
                'nama' => 'Aset Lama Fiktif',
                'kode_kategori' => 'LKP',
                'tanggal_perolehan' => '2022-01-15',
                'nilai_perolehan' => '1.200.000',
                'akumulasi_penyusutan_awal' => 600000,
                'kondisi' => 'Rusak ringan',
            ],
        ]), $this->sarpras);

        $this->assertTrue($hasil->berhasil(), implode("\n", $hasil->galat));
        $aset = Aset::query()->sole();
        $this->assertSame(AsalAset::SaldoAwal, $aset->asal);
        $this->assertStringStartsWith('LKP.2022.', $aset->kode);
        $this->assertSame(12, $aset->umur_ekonomis_bulan); // default kategori
        $this->assertSame(600000.0, $aset->nilaiBuku());
        // Tanggal saldo awal otomatis: akhir bulan lalu.
        $this->assertSame(now()->subMonthNoOverflow()->endOfMonth()->toDateString(), $aset->tanggal_saldo_awal->toDateString());
    }

    public function test_form_aset_lama_mengisi_tanggal_saldo_awal_otomatis(): void
    {
        $data = [
            'nama' => 'Meja Fiktif',
            'kategori_aset_id' => $this->kategoriLengkap->id,
            'ruangan_id' => $this->ruangan->id,
            'sumber_dana_id' => $this->sumberDana->id,
            'nilai_residu' => 0,
            'nilai_perolehan' => 1200000,
            'kondisi' => 'baik',
            'kelompok_penyusutan' => 'kelompok_1',
        ];

        // Diperoleh tahun lalu → posisi akumulasi = akhir bulan lalu.
        $this->actingAs($this->sarpras)
            ->post(route('master.aset.store'), $data + ['tanggal_perolehan' => now()->subYear()->toDateString()])
            ->assertSessionHasNoErrors();
        $lama = Aset::query()->where('nama', 'Meja Fiktif')->latest('id')->first();
        $this->assertSame(now()->subMonthNoOverflow()->endOfMonth()->toDateString(), $lama->tanggal_saldo_awal->toDateString());

        // Diperoleh bulan ini → akhir bulan perolehan; penyusutan mulai bulan depan.
        $this->post(route('master.aset.store'), $data + ['tanggal_perolehan' => now()->startOfMonth()->toDateString()])
            ->assertSessionHasNoErrors();
        $baru = Aset::query()->latest('id')->first();
        $this->assertSame(now()->endOfMonth()->toDateString(), $baru->tanggal_saldo_awal->toDateString());
        $this->assertSame(now()->addMonthNoOverflow()->format('Y-m'), $baru->periodeMulaiPenyusutan());
    }

    public function test_kategori_penyusutan_menentukan_umur_dan_akumulasi_awal_otomatis(): void
    {
        // Kelompok 1 = 4 tahun (48 bulan). Rp4.800.000 → Rp100.000 per bulan.
        $perolehan = now()->subMonthsNoOverflow(13)->startOfMonth();
        $this->actingAs($this->sarpras)
            ->post(route('master.aset.store'), [
                'nama' => 'Laptop Fiktif',
                'kategori_aset_id' => $this->kategoriLengkap->id,
                'ruangan_id' => $this->ruangan->id,
                'sumber_dana_id' => $this->sumberDana->id,
                'nilai_residu' => 0,
                'tanggal_perolehan' => $perolehan->toDateString(),
                'nilai_perolehan' => 4800000,
                'kondisi' => 'baik',
                'kelompok_penyusutan' => 'kelompok_1',
            ])
            ->assertSessionHasNoErrors();

        $aset = Aset::query()->where('nama', 'Laptop Fiktif')->sole();
        $this->assertSame(\App\Enums\KelompokPenyusutan::Kelompok1, $aset->kelompok_penyusutan);
        $this->assertSame(48, $aset->umur_ekonomis_bulan);
        // Mulai bulan setelah perolehan s.d. akhir bulan lalu = 12 bulan.
        $this->assertSame(1200000.0, (float) $aset->akumulasi_penyusutan_awal);
        $this->assertSame(3600000.0, $aset->nilaiBuku());
    }

    public function test_kategori_penyusutan_wajib_dipilih(): void
    {
        $this->actingAs($this->sarpras)
            ->post(route('master.aset.store'), [
                'nama' => 'Meja Fiktif',
                'kategori_aset_id' => $this->kategoriLengkap->id,
                'ruangan_id' => $this->ruangan->id,
                'sumber_dana_id' => $this->sumberDana->id,
                'nilai_residu' => 0,
                'tanggal_perolehan' => now()->subYear()->toDateString(),
                'nilai_perolehan' => 1000000,
                'kondisi' => 'baik',
            ])
            ->assertSessionHasErrors('kelompok_penyusutan');
    }

    public function test_impor_aset_lama_dengan_kategori_penyusutan(): void
    {
        $hasil = app(ImporAsetLamaService::class)->proses($this->koleksi([
            [
                'nama' => 'Gedung Fiktif',
                'kode_kategori' => 'LKP',
                'tanggal_perolehan' => now()->subMonthsNoOverflow(13)->startOfMonth()->toDateString(),
                'nilai_perolehan' => 24000000,
                'kategori_penyusutan' => 'Permanen',
            ],
            [
                'nama' => 'Kursi Fiktif',
                'kode_kategori' => 'LKP',
                'tanggal_perolehan' => '2022-01-15',
                'nilai_perolehan' => 100000,
                'kategori_penyusutan' => 'kelompok 9',
            ],
        ]), $this->sarpras);

        $this->assertFalse($hasil->berhasil());
        $this->assertStringContainsString('kategori_penyusutan "kelompok 9" tidak dikenal', implode("\n", $hasil->galat));

        $hasil = app(ImporAsetLamaService::class)->proses($this->koleksi([
            [
                'nama' => 'Gedung Fiktif',
                'kode_kategori' => 'LKP',
                'tanggal_perolehan' => now()->subMonthsNoOverflow(13)->startOfMonth()->toDateString(),
                'nilai_perolehan' => 24000000,
                'kategori_penyusutan' => 'Permanen',
            ],
        ]), $this->sarpras);
        $this->assertTrue($hasil->berhasil(), implode("\n", $hasil->galat));
        $aset = Aset::query()->sole();
        $this->assertSame(240, $aset->umur_ekonomis_bulan);
        // Rp24.000.000 ÷ 240 = Rp100.000/bulan × 12 bulan.
        $this->assertSame(1200000.0, (float) $aset->akumulasi_penyusutan_awal);
    }

    public function test_impor_aset_lama_menolak_akumulasi_berlebih(): void
    {
        $hasil = app(ImporAsetLamaService::class)->proses($this->koleksi([
            [
                'nama' => 'Aset Fiktif',
                'kode_kategori' => 'LKP',
                'tanggal_perolehan' => '2022-01-15',
                'nilai_perolehan' => 1000000,
                'akumulasi_penyusutan_awal' => 2000000,
            ],
        ]), $this->sarpras);

        $this->assertFalse($hasil->berhasil());
        $this->assertStringContainsString('akumulasi_penyusutan_awal melebihi', $hasil->galat[0]);
        $this->assertSame(0, Aset::query()->count());
    }

    public function test_templat_impor_dapat_diunduh(): void
    {
        $this->actingAs($this->sarpras)
            ->get(route('master.impor.templat', 'peminjam'))
            ->assertOk()
            ->assertDownload('templat-impor-peminjam.xlsx');

        $this->actingAs($this->kepalaSekolah)
            ->get(route('master.impor.templat', 'aset'))
            ->assertForbidden();

        $this->assertSame(JenisPeminjam::Siswa, JenisPeminjam::from('siswa'));
    }
}
