<?php

namespace Tests\Feature;

use App\Enums\KondisiAset;
use App\Enums\StatusAset;
use App\Enums\StatusJurnal;
use App\Enums\StatusPerbaikan;
use App\Exceptions\AturanBisnisException;
use App\Models\Jurnal;
use App\Services\JournalService;
use App\Services\PerbaikanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanDataUji;
use Tests\TestCase;

class PerbaikanTest extends TestCase
{
    use RefreshDatabase, SiapkanDataUji;

    private PerbaikanService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataUji();
        $this->service = app(PerbaikanService::class);
    }

    private function perbaikanTerkirim(int $asetId)
    {
        $p = $this->service->lapor(['aset_id' => $asetId, 'tanggal_lapor' => now()->subDays(3)->toDateString(), 'keluhan' => 'Rusak'], $this->sarpras);
        $this->service->kirimKeTeknisi($p, 'Bengkel Uji', now()->subDays(2)->toDateString());

        return $p->refresh();
    }

    public function test_biaya_dengan_akun_lengkap_membentuk_jurnal_diposting(): void
    {
        $aset = $this->buatAset();
        $p = $this->perbaikanTerkirim($aset->id);
        $this->assertSame(StatusAset::Perbaikan, $aset->refresh()->status);

        $hasil = $this->service->selesai($p, [
            'tanggal_selesai' => now()->toDateString(),
            'biaya' => 250000,
            'sumber_dana_id' => $this->sumberDana->id,
            'kondisi_setelah' => KondisiAset::Baik->value,
        ], $this->sarpras);

        $this->assertSame(StatusPerbaikan::SelesaiDiperbaiki, $hasil['perbaikan']->status);
        $this->assertSame(StatusAset::Tersedia, $aset->refresh()->status);
        $this->assertSame(StatusJurnal::Diposting, $hasil['jurnal']->status);
        $this->assertTrue($hasil['jurnal']->seimbang());
        $this->assertSame($this->akunBebanPemeliharaan->id, $hasil['jurnal']->detail->firstWhere('debit', '>', 0)->akun_id);
        $this->assertSame($this->akunBank->id, $hasil['jurnal']->detail->firstWhere('kredit', '>', 0)->akun_id);
    }

    public function test_akun_beban_belum_diatur_tetap_tersimpan_dengan_jurnal_draf(): void
    {
        $aset = $this->buatAset(['kategori_aset_id' => $this->kategoriTanpaBeban->id]);
        $p = $this->perbaikanTerkirim($aset->id);

        $hasil = $this->service->selesai($p, [
            'tanggal_selesai' => now()->toDateString(),
            'biaya' => 150000,
            'sumber_dana_id' => $this->sumberDana->id,
        ], $this->sarpras);

        // DITETAPKAN SEKOLAH: perbaikan tersimpan, jurnal Draf.
        $this->assertSame(StatusPerbaikan::SelesaiDiperbaiki, $p->refresh()->status);
        $jurnal = $hasil['jurnal'];
        $this->assertSame(StatusJurnal::Draf, $jurnal->status);
        $this->assertStringContainsString('akun beban pemeliharaan dan perbaikan', $jurnal->akunBelumDiatur()[0]);

        // Setelah akun diatur, draf dapat diposting.
        $this->kategoriTanpaBeban->update(['akun_beban_pemeliharaan_id' => $this->akunBebanPemeliharaan->id]);
        $this->assertSame(1, app(JournalService::class)->postingDrafYangSiap());

        $jurnal = Jurnal::query()->with('detail')->find($jurnal->id);
        $this->assertSame(StatusJurnal::Diposting, $jurnal->status);
        $this->assertTrue($jurnal->siapDiposting());
    }

    public function test_biaya_nol_tidak_membentuk_jurnal(): void
    {
        $aset = $this->buatAset();
        $p = $this->perbaikanTerkirim($aset->id);

        $hasil = $this->service->tidakDapatDiperbaiki($p, ['tanggal_selesai' => now()->toDateString(), 'biaya' => 0], $this->sarpras);

        $this->assertNull($hasil['jurnal']);
        $this->assertSame(StatusAset::RusakBerat, $aset->refresh()->status);
        $this->assertSame(KondisiAset::RusakBerat, $aset->kondisi);
        $this->assertSame(0, Jurnal::query()->count());
    }

    public function test_aset_dipinjam_tidak_dapat_dikirim_ke_teknisi(): void
    {
        $aset = $this->buatAset();
        $aset->transisiKe(StatusAset::Dipinjam);
        $p = $this->service->lapor(['aset_id' => $aset->id, 'tanggal_lapor' => now()->toDateString(), 'keluhan' => 'Rusak'], $this->sarpras);

        $this->expectException(AturanBisnisException::class);
        $this->service->kirimKeTeknisi($p, 'Bengkel Uji', now()->toDateString());
    }

    public function test_biaya_tanpa_sumber_dana_ditolak_di_form(): void
    {
        $aset = $this->buatAset();
        $p = $this->perbaikanTerkirim($aset->id);

        $this->actingAs($this->sarpras)
            ->post(route('transaksi.perbaikan.selesaikan', $p), [
                'hasil_akhir' => 'selesai',
                'tanggal_selesai' => now()->toDateString(),
                'biaya' => 100000,
                'kondisi_setelah' => 'baik',
            ])
            ->assertSessionHasErrors('sumber_dana_id');
    }

    public function test_tanggal_selesai_boleh_setelah_hari_ini(): void
    {
        $aset = $this->buatAset();
        $p = $this->perbaikanTerkirim($aset->id);

        $this->actingAs($this->sarpras)
            ->post(route('transaksi.perbaikan.selesaikan', $p), [
                'hasil_akhir' => 'selesai',
                'tanggal_selesai' => now()->addDays(5)->toDateString(),
                'biaya' => 0,
                'kondisi_setelah' => 'baik',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(now()->addDays(5)->toDateString(), $p->refresh()->tanggal_selesai->toDateString());
    }
}
