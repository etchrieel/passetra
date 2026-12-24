<?php

namespace Tests\Feature;

use App\Enums\HasilRekomendasi;
use App\Enums\KondisiAset;
use App\Enums\StatusAset;
use App\Enums\StatusPenghapusan;
use App\Services\PenghapusanService;
use App\Services\PenilaiPenghapusanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanDataUji;
use Tests\TestCase;

class PenghapusanTest extends TestCase
{
    use RefreshDatabase, SiapkanDataUji;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataUji();
    }

    public function test_penilai_deterministik_dengan_rincian_dan_alasan(): void
    {
        // Rusak berat (100×30%) + umur lewat (100×25%) + tanpa biaya perbaikan (0×20%)
        // + nilai buku habis (100×15%) + tidak pernah dipinjam (100×10%) = 80.
        $aset = $this->buatAset([
            'kondisi' => KondisiAset::RusakBerat,
            'tanggal_perolehan' => now()->subYears(5)->toDateString(),
            'umur_ekonomis_bulan' => 48,
            'nilai_perolehan' => 4800000,
            'akumulasi_penyusutan_awal' => 4800000,
        ]);

        $penilai = app(PenilaiPenghapusanService::class);
        $a = $penilai->hitung($aset);
        $b = $penilai->hitung($aset);

        $this->assertSame($a['skor'], $b['skor']);
        $this->assertSame(80.0, $a['skor']);
        $this->assertSame(HasilRekomendasi::DisarankanDihapus, $a['hasil']);
        $this->assertSame(['kondisi', 'umur', 'biaya_perbaikan', 'nilai_buku', 'frekuensi_pemakaian'], array_keys($a['rincian']));
        $this->assertSame(30.0, $a['rincian']['kondisi']['kontribusi']);
        $this->assertStringContainsString('keputusan akhir ada di Kepala Sekolah', $a['alasan']);

        $rekomendasi = $penilai->nilai($aset, $this->sarpras);
        $this->assertSame('80.00', $rekomendasi->skor);
        $this->assertSame([30, 25, 20, 15, 10], array_values($rekomendasi->konfigurasi['bobot']));
    }

    public function test_disetujui_membentuk_jurnal_dan_aset_dihapus(): void
    {
        $aset = $this->buatAset([
            'kondisi' => KondisiAset::RusakBerat,
            'nilai_perolehan' => 1200000,
            'akumulasi_penyusutan_awal' => 900000,
        ]);
        $service = app(PenghapusanService::class);

        $usulan = $service->usulkan([
            'aset_id' => $aset->id,
            'tanggal_usul' => now()->subDay()->toDateString(),
            'alasan' => 'Rusak berat uji',
        ], $this->sarpras);

        $this->assertFalse($this->sarpras->can('setujui', $usulan));
        $this->assertTrue($this->kepalaSekolah->can('setujui', $usulan));

        $jurnal = $service->setujui($usulan, now()->toDateString(), null, $this->kepalaSekolah);

        $this->assertSame(StatusPenghapusan::Disetujui, $usulan->refresh()->status);
        $this->assertSame(StatusAset::Dihapus, $aset->refresh()->status);
        $this->assertTrue($jurnal->seimbang());

        $detail = $jurnal->detail->keyBy('akun_id');
        $this->assertSame('900000.00', $detail[$this->akunAkumulasi->id]->debit);
        $this->assertSame('300000.00', $detail[$this->akunKerugian->id]->debit);
        $this->assertSame('1200000.00', $detail[$this->akunAset->id]->kredit);
    }

    public function test_tanggal_usul_harus_hari_ini(): void
    {
        $aset = $this->buatAset();
        $data = fn (string $tanggal) => ['aset_id' => $aset->id, 'tanggal_usul' => $tanggal, 'alasan' => 'Rusak berat uji'];
        $kemarin = now()->subDay()->toDateString();

        $this->actingAs($this->sarpras)
            ->post(route('transaksi.penghapusan.store'), $data($kemarin))
            ->assertSessionHasErrors('tanggal_usul');
        $this->assertStringStartsWith('Tanggal usul tidak boleh sebelum tanggal hari ini', session('errors')->first('tanggal_usul'));

        $this->post(route('transaksi.penghapusan.store'), $data(now()->addDay()->toDateString()))
            ->assertSessionHasErrors('tanggal_usul');
        $this->assertStringStartsWith('Tanggal usul tidak boleh melewati tanggal hari ini', session('errors')->first('tanggal_usul'));
        $this->assertSame(0, \App\Models\Penghapusan::query()->count());

        $this->post(route('transaksi.penghapusan.store'), $data(now()->toDateString()))
            ->assertSessionHasNoErrors();

        // Usulan lama boleh diubah selama tanggalnya tetap.
        $usulan = \App\Models\Penghapusan::query()->sole();
        $usulan->forceFill(['tanggal_usul' => $kemarin])->save();
        $this->put(route('transaksi.penghapusan.update', $usulan), $data($kemarin))
            ->assertSessionHasNoErrors();
        $this->put(route('transaksi.penghapusan.update', $usulan), $data(now()->subDays(2)->toDateString()))
            ->assertSessionHasErrors('tanggal_usul');
    }

    public function test_ditolak_tidak_mengubah_aset(): void
    {
        $aset = $this->buatAset();
        $service = app(PenghapusanService::class);

        $usulan = $service->usulkan(['aset_id' => $aset->id, 'tanggal_usul' => now()->toDateString(), 'alasan' => 'Uji tolak'], $this->sarpras);

        $this->actingAs($this->kepalaSekolah)
            ->post(route('transaksi.penghapusan.tolak', $usulan), ['alasan' => 'Masih layak dipakai'])
            ->assertRedirect(route('transaksi.penghapusan.show', $usulan));

        $this->assertSame(StatusPenghapusan::Ditolak, $usulan->refresh()->status);
        $this->assertSame(StatusAset::Tersedia, $aset->refresh()->status);
    }
}
