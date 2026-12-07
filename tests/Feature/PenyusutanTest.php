<?php

namespace Tests\Feature;

use App\Enums\JenisJurnal;
use App\Exceptions\AturanBisnisException;
use App\Models\Jurnal;
use App\Models\Penyusutan;
use App\Services\PenyusutanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanDataUji;
use Tests\TestCase;

class PenyusutanTest extends TestCase
{
    use RefreshDatabase, SiapkanDataUji;

    private PenyusutanService $service;

    private string $bulanLalu;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataUji();
        $this->service = app(PenyusutanService::class);
        // Aset uji: saldo awal per akhir 2 bulan lalu → periode pertama = bulan lalu.
        $this->bulanLalu = now()->startOfMonth()->subMonth()->format('Y-m');
    }

    public function test_garis_lurus_dan_jurnal_beban_akumulasi(): void
    {
        $aset = $this->buatAset(['nilai_perolehan' => 1200000, 'umur_ekonomis_bulan' => 12]);

        $hasil = $this->service->jalankan($this->bulanLalu, $this->sarpras);

        $this->assertSame(1, $hasil->diproses);
        $penyusutan = Penyusutan::query()->where('aset_id', $aset->id)->sole();
        $this->assertSame('100000.00', $penyusutan->nilai);
        $this->assertSame('1100000.00', $penyusutan->nilai_buku_sesudah);

        $jurnal = $penyusutan->jurnal()->with('detail')->sole();
        $this->assertSame(JenisJurnal::Penyusutan, $jurnal->jenis);
        $this->assertTrue($jurnal->seimbang());
        $this->assertSame($this->akunBebanPenyusutan->id, $jurnal->detail->firstWhere('debit', '>', 0)->akun_id);
        $this->assertSame($this->akunAkumulasi->id, $jurnal->detail->firstWhere('kredit', '>', 0)->akun_id);
    }

    public function test_satu_periode_tidak_disusutkan_dua_kali(): void
    {
        $this->buatAset();

        $this->service->jalankan($this->bulanLalu);
        $ulang = $this->service->jalankan($this->bulanLalu);

        $this->assertSame(0, $ulang->diproses);
        $this->assertSame(1, $ulang->sudahAda);
        $this->assertSame(1, Penyusutan::query()->count());
        $this->assertSame(1, Jurnal::query()->count());
    }

    public function test_nilai_buku_tidak_turun_di_bawah_residu(): void
    {
        // Sisa yang boleh disusutkan: 1.000.000 − 100.000 − 850.000 = 50.000 (< 300.000/bulan).
        $aset = $this->buatAset([
            'nilai_perolehan' => 1000000,
            'nilai_residu' => 100000,
            'umur_ekonomis_bulan' => 3,
            'akumulasi_penyusutan_awal' => 850000,
        ]);

        $this->service->jalankan($this->bulanLalu);
        $this->service->jalankan(now()->format('Y-m'));

        $this->assertSame('50000.00', Penyusutan::query()->where('aset_id', $aset->id)->sole()->nilai);
        $this->assertSame(100000.0, $aset->refresh()->nilaiBuku());
    }

    public function test_akun_belum_diatur_dilewati_dan_dibatalkan(): void
    {
        $this->kategoriLengkap->update(['akun_beban_penyusutan_id' => null]);
        $aset = $this->buatAset();

        $hasil = $this->service->jalankan($this->bulanLalu);

        $this->assertSame(0, $hasil->diproses);
        $this->assertCount(1, $hasil->dilewati);
        $this->assertSame($aset->kode, $hasil->dilewati[0]['kode']);
        $this->assertStringContainsString('akun beban penyusutan', $hasil->dilewati[0]['alasan']);
        $this->assertSame(0, Penyusutan::query()->count());
    }

    public function test_periode_masa_depan_ditolak(): void
    {
        $this->expectException(AturanBisnisException::class);
        $this->service->jalankan(now()->addMonth()->format('Y-m'));
    }

    public function test_artisan_command(): void
    {
        $this->buatAset();

        $this->artisan('passetra:penyusutan', ['periode' => $this->bulanLalu])->assertSuccessful();
        $this->artisan('passetra:penyusutan', ['periode' => 'salah'])->assertFailed();

        $this->assertSame(1, Penyusutan::query()->count());
    }
}
