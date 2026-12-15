<?php

namespace Tests\Feature;

use App\Enums\JenisJurnal;
use App\Exceptions\AturanBisnisException;
use App\Models\Aset;
use App\Models\Jurnal;
use App\Models\Penyusutan;
use App\Services\PenyusutanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\SiapkanDataUji;
use Tests\TestCase;

/**
 * Penyusutan garis lurus TAHUNAN: beban per tahun = (perolehan − residu) ÷ umur (tahun),
 * penuh mulai tahun setelah perolehan; satu baris & satu jurnal per aset per tahun,
 * dicatat per 31 Desember.
 */
class PenyusutanTest extends TestCase
{
    use RefreshDatabase, SiapkanDataUji;

    private PenyusutanService $service;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-02-10 09:00:00');
        $this->siapkanDataUji();
        $this->service = app(PenyusutanService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Aset lama Rp1.200.000, umur 24 bulan → Rp50.000/bulan; penyusutan mulai bulan setelah saldo awal. */
    private function asetLama(string $tanggalSaldoAwal, array $atribut = []): Aset
    {
        return $this->buatAset(array_merge([
            'tanggal_perolehan' => '2025-01-10',
            'tanggal_saldo_awal' => $tanggalSaldoAwal,
            'nilai_perolehan' => 1200000,
            'umur_ekonomis_bulan' => 24,
        ], $atribut));
    }

    public function test_satu_tahun_penuh_satu_jurnal_per_31_desember(): void
    {
        $aset = $this->asetLama('2025-12-31');

        $hasil = $this->service->jalankan('2026', $this->sarpras);

        $this->assertSame(1, $hasil->diproses);
        $penyusutan = Penyusutan::query()->where('aset_id', $aset->id)->sole();
        $this->assertSame('2026', $penyusutan->periode);
        $this->assertSame('2026-12-31', $penyusutan->tanggal->toDateString());
        $this->assertSame('600000.00', $penyusutan->nilai);          // 1.200.000 ÷ 2 tahun
        $this->assertSame('600000.00', $penyusutan->nilai_buku_sesudah);

        $jurnal = $penyusutan->jurnal()->with('detail')->sole();
        $this->assertSame(JenisJurnal::Penyusutan, $jurnal->jenis);
        $this->assertSame('2026-12-31', $jurnal->tanggal->toDateString());
        $this->assertStringEndsWith('tahun 2026', $jurnal->keterangan);
        $this->assertTrue($jurnal->seimbang());
        $this->assertSame($this->akunBebanPenyusutan->id, $jurnal->detail->firstWhere('debit', '>', 0)->akun_id);
        $this->assertSame($this->akunAkumulasi->id, $jurnal->detail->firstWhere('kredit', '>', 0)->akun_id);
    }

    public function test_tahun_perolehan_tidak_disusutkan_lalu_penuh_tahun_berikutnya(): void
    {
        // Aset pengadaan diperoleh Juli 2026: 2026 tidak disusutkan, 2027 penuh 1 tahun.
        $aset = $this->buatAset([
            'asal' => \App\Enums\AsalAset::Pengadaan->value,
            'tanggal_perolehan' => '2026-07-15',
            'tanggal_saldo_awal' => null,
            'nilai_perolehan' => 1200000,
            'umur_ekonomis_bulan' => 24,
        ]);
        $this->assertSame('2027', $aset->tahunMulaiPenyusutan());

        $this->service->jalankan('2026');
        $this->assertSame(0, Penyusutan::query()->count());

        Carbon::setTestNow('2028-01-01 01:00:00');
        $this->service->jalankan('2027');
        $this->assertSame('600000.00', Penyusutan::query()->where('aset_id', $aset->id)->sole()->nilai);
    }

    public function test_akumulasi_awal_aset_lama_dihitung_per_tahun(): void
    {
        // Diperoleh 2023, saldo awal 31-12-2025: 2024 & 2025 = 2 tahun × 300.000.
        $akumulasi = Aset::hitungAkumulasiAwal(1200000, 0, 48, '2023-05-10', '2025-12-31');
        $this->assertSame(600000.0, $akumulasi);
        // Saldo awal otomatis: 31 Desember tahun lalu (sekarang Februari 2027).
        $this->assertSame('2026-12-31', Aset::tanggalSaldoAwalOtomatis('2020-03-01')->toDateString());
        $this->assertSame('2027-12-31', Aset::tanggalSaldoAwalOtomatis('2027-01-20')->toDateString());
    }

    public function test_bulan_yang_sudah_dijurnal_bulanan_tidak_dihitung_ulang(): void
    {
        $aset = $this->asetLama('2025-12-31');
        foreach (['2026-10' => '2026-10-31', '2026-11' => '2026-11-30'] as $periode => $tanggal) {
            Penyusutan::query()->create([
                'aset_id' => $aset->id, 'periode' => $periode, 'tanggal' => $tanggal, 'nilai' => 50000,
                'akumulasi_sebelum' => 0, 'akumulasi_sesudah' => 0, 'nilai_buku_sesudah' => 0,
            ]);
        }

        $this->service->jalankan('2026');

        $tahunan = Penyusutan::query()->where('aset_id', $aset->id)->where('periode', '2026')->sole();
        $this->assertSame('500000.00', $tahunan->nilai);              // 600.000 setahun − 100.000 yang sudah dijurnal
        $this->assertSame('100000.00', $tahunan->akumulasi_sebelum);  // jurnal lama ikut akumulasi
        $this->assertSame(600000.0, $aset->refresh()->nilaiBuku());
    }

    public function test_satu_tahun_tidak_disusutkan_dua_kali(): void
    {
        $this->asetLama('2025-12-31');

        $this->service->jalankan('2026');
        $ulang = $this->service->jalankan('2026');

        $this->assertSame(0, $ulang->diproses);
        $this->assertSame(1, $ulang->sudahAda);
        $this->assertSame(1, Penyusutan::query()->count());
        $this->assertSame(1, Jurnal::query()->count());
    }

    public function test_nilai_buku_tidak_turun_di_bawah_residu(): void
    {
        // Sisa yang boleh disusutkan: 1.000.000 − 100.000 − 850.000 = 50.000 (< beban setahun).
        $aset = $this->asetLama('2025-12-31', [
            'nilai_perolehan' => 1000000,
            'nilai_residu' => 100000,
            'umur_ekonomis_bulan' => 12,
            'akumulasi_penyusutan_awal' => 850000,
        ]);

        $this->service->jalankan('2026');

        $this->assertSame('50000.00', Penyusutan::query()->where('aset_id', $aset->id)->sole()->nilai);
        $this->assertSame(100000.0, $aset->refresh()->nilaiBuku());
    }

    public function test_tahun_lama_tidak_disisipkan_setelah_tahun_berikutnya(): void
    {
        $aset = $this->asetLama('2024-12-31');
        $this->service->jalankan('2026');

        $hasil = $this->service->jalankan('2025');

        $this->assertSame(0, $hasil->diproses);
        $this->assertSame($aset->kode, $hasil->dilewati[0]['kode']);
    }

    public function test_akun_belum_diatur_dilewati_dan_dibatalkan(): void
    {
        $this->kategoriLengkap->update(['akun_beban_penyusutan_id' => null]);
        $aset = $this->asetLama('2025-12-31');

        $hasil = $this->service->jalankan('2026');

        $this->assertSame(0, $hasil->diproses);
        $this->assertCount(1, $hasil->dilewati);
        $this->assertSame($aset->kode, $hasil->dilewati[0]['kode']);
        $this->assertStringContainsString('akun beban penyusutan', $hasil->dilewati[0]['alasan']);
        $this->assertSame(0, Penyusutan::query()->count());
    }

    public function test_tahun_berjalan_baru_boleh_di_bulan_desember(): void
    {
        $this->asetLama('2025-12-31');

        try {
            $this->service->jalankan('2027');
            $this->fail('Tahun berjalan seharusnya ditolak sebelum Desember.');
        } catch (AturanBisnisException $e) {
            $this->assertStringContainsString('mulai bulan Desember', $e->getMessage());
        }

        Carbon::setTestNow('2027-12-05 09:00:00');
        $this->assertSame('2027', PenyusutanService::tahunTerakhirBolehDiproses());
        $this->service->jalankan('2026');
        $hasil = $this->service->jalankan('2027');
        $this->assertSame(1, $hasil->diproses);
    }

    public function test_tahun_masa_depan_dan_format_salah_ditolak(): void
    {
        foreach (['2028', '2026-01', 'abcd'] as $salah) {
            try {
                $this->service->jalankan($salah);
                $this->fail("Periode {$salah} seharusnya ditolak.");
            } catch (AturanBisnisException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_artisan_command_default_tahun_lalu(): void
    {
        $this->asetLama('2025-12-31');

        $this->artisan('passetra:penyusutan')->assertSuccessful();
        $this->artisan('passetra:penyusutan', ['periode' => 'salah'])->assertFailed();

        $this->assertSame('2026', Penyusutan::query()->sole()->periode);
    }

    public function test_jalankan_lewat_halaman_penyusutan(): void
    {
        $this->asetLama('2025-12-31');

        $this->actingAs($this->sarpras)->post(route('transaksi.penyusutan.jalankan'), ['periode' => '2026-01'])
            ->assertSessionHasErrors('periode');

        $this->post(route('transaksi.penyusutan.jalankan'), ['periode' => '2026'])
            ->assertRedirect(route('transaksi.penyusutan.index', ['periode' => '2026']))
            ->assertSessionHas('berhasil', fn ($pesan) => str_starts_with($pesan, 'Penyusutan tahun 2026: 1 aset disusutkan'));

        $this->get(route('transaksi.penyusutan.index'))
            ->assertOk()
            ->assertSee('Jalankan penyusutan tahunan')
            ->assertSee('Total penyusutan tahun');
    }

    public function test_halaman_hanya_menampilkan_tahun_dan_menggabung_data_bulanan_lama(): void
    {
        $aset = $this->asetLama('2025-12-31');
        foreach (['2026-10' => '2026-10-31', '2026-11' => '2026-11-30'] as $periode => $tanggal) {
            Penyusutan::query()->create([
                'aset_id' => $aset->id, 'periode' => $periode, 'tanggal' => $tanggal, 'nilai' => 50000,
                'akumulasi_sebelum' => 0, 'akumulasi_sesudah' => 0, 'nilai_buku_sesudah' => 0,
            ]);
        }
        $this->service->jalankan('2026');

        // Tautan lama berformat bulan diarahkan ke tahunnya.
        $this->actingAs($this->sarpras)->get(route('transaksi.penyusutan.index', ['periode' => '2026-11']))
            ->assertRedirect(route('transaksi.penyusutan.index', ['periode' => '2026']));

        $halaman = $this->get(route('transaksi.penyusutan.index', ['periode' => '2026']))
            ->assertOk()
            ->assertSee('<option value="2026" selected>', false)
            ->assertDontSee('value="2026-10"', false)
            ->assertDontSee('value="2026-11"', false)
            ->assertSee('gabungan 3 jurnal');
        // Satu baris aset untuk tahun itu, berisi total setahun.
        $this->assertSame(1, $halaman->viewData('penyusutan')->total());
        $this->assertSame('600000.00', (string) $halaman->viewData('penyusutan')->first()->nilai);

        $this->get(route('master.aset.show', $aset))
            ->assertOk()
            ->assertSee('Riwayat penyusutan per tahun')
            ->assertSee('Penyusutan per tahun')
            ->assertDontSee('Penyusutan per bulan');
    }

    public function test_laporan_nilai_aset_memakai_tanggal_penyusutan(): void
    {
        $aset = $this->asetLama('2025-12-31');
        $this->service->jalankan('2026');

        $this->assertSame(600000.0, $aset->refresh()->nilaiBuku('2026-12-31'));
        $this->assertSame(1200000.0, $aset->nilaiBuku('2026-12-30'));   // jurnal tahunan baru per 31 Desember

        $data = app(\App\Services\LaporanService::class)->nilaiAset('2026-01-01', '2026-12-31');
        $this->assertSame('600000.00', $data['total']['susut_periode']);
    }
}
