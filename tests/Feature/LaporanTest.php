<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Akun;
use App\Models\JurnalDetail;
use App\Models\LogAktivitas;
use App\Models\Penomoran;
use App\Models\User;
use App\Services\LaporanService;
use App\Support\Uang;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    private User $sarpras;

    private User $kepsek;

    /** Rentang lebar agar mencakup seluruh data demo. */
    private array $rentang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->sarpras = User::role(Peran::Sarpras->value)->firstOrFail();
        $this->kepsek = User::role(Peran::KepalaSekolah->value)->firstOrFail();
        $this->rentang = ['dari' => now()->subYears(6)->toDateString(), 'sampai' => now()->endOfYear()->toDateString()]; // penyusutan tahunan dicatat per 31 Desember
    }

    public function test_tampilan_layar_semua_laporan(): void
    {
        $this->actingAs($this->kepsek)->get(route('laporan.index'))->assertOk();
        $this->actingAs($this->kepsek)->get(route('laporan.nilai-aset'))->assertOk()->assertSee('Bulan ini');

        foreach (['laporan.nilai-aset', 'laporan.jurnal-umum', 'laporan.penyusutan', 'laporan.manajemen-aset'] as $route) {
            $this->actingAs($this->sarpras)->get(route($route, $this->rentang))->assertOk()->assertSee('Cetak');
        }

        $this->actingAs($this->sarpras)->get(route('laporan.manajemen-aset', $this->rentang))
            ->assertSee('Rekap peminjaman per jenis peminjam')
            ->assertSee('Siswa')->assertSee('Guru')->assertSee('Tenaga Kependidikan');

        $this->actingAs($this->sarpras)->get(route('dasbor'))->assertOk()->assertSee('Perlu tindakan');
        $this->actingAs($this->kepsek)->get(route('dasbor'))->assertOk()->assertSee('pengadaan menunggu persetujuan');
    }

    public function test_cetak_pdf_dan_excel(): void
    {
        foreach (['laporan.nilai-aset', 'laporan.jurnal-umum', 'laporan.penyusutan', 'laporan.manajemen-aset'] as $route) {
            $pdf = $this->actingAs($this->kepsek)->get(route($route, $this->rentang + ['format' => 'pdf']));
            $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $pdf->getContent());

            $this->actingAs($this->kepsek)->get(route($route, $this->rentang + ['format' => 'excel']))
                ->assertOk()->assertDownload();
        }
    }

    public function test_laporan_manajemen_resmi_mendapat_nomor_dan_tercatat(): void
    {
        $sebelum = (int) Penomoran::query()->where('jenis', 'laporan')->sum('nomor_terakhir');

        $this->actingAs($this->kepsek)->get(route('laporan.manajemen-aset', $this->rentang + ['format' => 'pdf']))->assertOk();

        $this->assertSame($sebelum + 1, (int) Penomoran::query()->where('jenis', 'laporan')->sum('nomor_terakhir'));
        $this->assertTrue(LogAktivitas::query()->where('aksi', 'cetak_laporan')->where('deskripsi', 'like', '%Manajemen Aset%nomor%')->exists());
    }

    public function test_angka_laporan_konsisten_dengan_jurnal(): void
    {
        $layanan = app(LaporanService::class);

        // Jurnal umum seimbang.
        $jurnal = $layanan->jurnalUmum($this->rentang['dari'], $this->rentang['sampai']);
        $this->assertSame($jurnal['total_debit'], $jurnal['total_kredit']);
        $this->assertGreaterThan(0, (float) $jurnal['total_debit']);

        // Nilai buku = perolehan − akumulasi.
        $nilai = $layanan->nilaiAset($this->rentang['dari'], $this->rentang['sampai']);
        $t = $nilai['total'];
        $this->assertSame(Uang::keSen($t['perolehan']) - Uang::keSen($t['akumulasi']), Uang::keSen($t['buku']));

        // Penyusutan pada laporan = kredit jurnal penyusutan ke akun akumulasi.
        $penyusutan = $layanan->penyusutan($this->rentang['dari'], $this->rentang['sampai']);
        $kreditAkumulasi = JurnalDetail::query()
            ->whereHas('jurnal', fn ($q) => $q->diposting()->where('jenis', 'penyusutan'))
            ->whereIn('akun_id', Akun::query()->where('nama', 'like', 'Akumulasi%')->pluck('id'))
            ->sum('kredit');
        $this->assertSame(Uang::keSen($kreditAkumulasi), Uang::keSen($penyusutan['total']));

        // Jurnal Draf tidak ikut dalam jurnal umum.
        $this->assertGreaterThan(0, $jurnal['jumlah_draf']);
        $this->assertTrue($jurnal['jurnal']->every(fn ($j) => $j->status->value === 'diposting'));
    }

    public function test_hanya_pengguna_berizin_yang_dapat_mencetak(): void
    {
        // Izin cetak dicabut sementara dari Sarpras.
        $this->sarpras->roles->first()->revokePermissionTo('laporan.cetak');
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($this->sarpras->fresh())->get(route('laporan.nilai-aset', ['format' => 'pdf']))->assertForbidden();
        $this->actingAs($this->sarpras->fresh())->get(route('laporan.nilai-aset'))->assertOk()->assertDontSee('Excel (.xlsx)');
    }
}
