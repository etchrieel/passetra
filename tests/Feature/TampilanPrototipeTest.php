<?php

namespace Tests\Feature;

use App\Enums\StatusJurnal;
use App\Enums\StatusPengadaan;
use App\Livewire\FormSelesaikanPerbaikan;
use App\Models\Pengadaan;
use App\Services\PerbaikanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\SiapkanDataUji;
use Tests\TestCase;

/**
 * Fitur yang ditambahkan mengikuti prototipe SVG.
 */
class TampilanPrototipeTest extends TestCase
{
    use RefreshDatabase, SiapkanDataUji;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->siapkanDataUji();
    }

    private function dataPengadaan(int $harga): array
    {
        return [
            'tanggal' => now()->toDateString(),
            'unit_pemohon' => 'Unit Uji',
            'keperluan' => 'Uji',
            'sumber_dana_id' => $this->sumberDana->id,
            'baris' => [['kategori_aset_id' => $this->kategoriLengkap->id, 'ruangan_id' => $this->ruangan->id, 'nama_barang' => 'Barang', 'jumlah' => 1, 'harga_satuan' => $harga, 'umur_ekonomis_bulan' => 48, 'nilai_residu_satuan' => 0]],
        ];
    }

    public function test_tombol_ajukan_langsung_mengajukan_pengadaan(): void
    {
        $this->actingAs($this->sarpras)->post(route('transaksi.pengadaan.store'), $this->dataPengadaan(1000000) + ['aksi' => 'ajukan']);

        $this->assertSame(StatusPengadaan::Diajukan, Pengadaan::query()->sole()->status);
    }

    public function test_ajukan_gagal_karena_saldo_tetap_menyimpan_draf_dan_kembali_ke_formulir(): void
    {
        $this->sumberDana->update(['saldo' => 500000]);

        $respons = $this->actingAs($this->sarpras)
            ->post(route('transaksi.pengadaan.store'), $this->dataPengadaan(1000000) + ['aksi' => 'ajukan']);

        $pengadaan = Pengadaan::query()->sole();
        $this->assertSame(StatusPengadaan::Draf, $pengadaan->status);
        $respons->assertRedirect(route('transaksi.pengadaan.edit', $pengadaan))
            ->assertSessionHasErrors('sumber_dana_id');
    }

    public function test_pakai_akun_ini_melengkapi_kategori_dari_layar_perbaikan(): void
    {
        $aset = $this->buatAset(['kategori_aset_id' => $this->kategoriTanpaBeban->id]);
        $service = app(PerbaikanService::class);
        $p = $service->lapor(['aset_id' => $aset->id, 'tanggal_lapor' => now()->toDateString(), 'keluhan' => 'Uji'], $this->sarpras);
        $service->kirimKeTeknisi($p, 'Bengkel Uji', now()->toDateString());

        $this->actingAs($this->sarpras);
        Livewire::test(FormSelesaikanPerbaikan::class, ['perbaikan' => $p->refresh()])
            ->set('biaya', '100000')
            ->set('sumber_dana_id', (string) $this->sumberDana->id)
            ->assertSee('Pakai akun ini')
            ->call('aturAkunBeban')
            ->assertHasErrors('akunBebanDipilih')
            ->set('akunBebanDipilih', (string) $this->akunBebanPemeliharaan->id)
            ->call('aturAkunBeban')
            ->assertHasNoErrors()
            ->assertSee('Artinya, dalam bahasa sehari-hari');

        $this->assertSame($this->akunBebanPemeliharaan->id, $this->kategoriTanpaBeban->refresh()->akun_beban_pemeliharaan_id);

        // Kepala Sekolah tidak boleh mengubah kategori dari layar ini.
        $this->actingAs($this->kepalaSekolah);
        $this->assertFalse($this->kepalaSekolah->can('update', $this->kategoriTanpaBeban));
    }

    public function test_jurnal_perbaikan_langsung_diposting_setelah_akun_dipasang(): void
    {
        $aset = $this->buatAset(['kategori_aset_id' => $this->kategoriTanpaBeban->id]);
        $this->kategoriTanpaBeban->update(['akun_beban_pemeliharaan_id' => $this->akunBebanPemeliharaan->id]);
        $service = app(PerbaikanService::class);
        $p = $service->lapor(['aset_id' => $aset->id, 'tanggal_lapor' => now()->toDateString(), 'keluhan' => 'Uji'], $this->sarpras);
        $service->kirimKeTeknisi($p, 'Bengkel Uji', now()->toDateString());

        $hasil = $service->selesai($p, ['tanggal_selesai' => now()->toDateString(), 'biaya' => 50000, 'sumber_dana_id' => $this->sumberDana->id], $this->sarpras);

        $this->assertSame(StatusJurnal::Diposting, $hasil['jurnal']->status);
    }

    public function test_pencarian_global(): void
    {
        $aset = $this->buatAset(['nama' => 'Proyektor Uji Cari']);

        $this->actingAs($this->sarpras)->get(route('cari', ['q' => 'Proyektor Uji']))
            ->assertOk()->assertSee('Proyektor Uji Cari');

        // Kode tepat langsung membuka detail.
        $this->actingAs($this->sarpras)->get(route('cari', ['q' => $aset->kode]))
            ->assertRedirect(route('master.aset.show', $aset));

        $this->actingAs($this->sarpras)->get(route('cari', ['q' => 'zzz-tidak-ada']))
            ->assertOk()->assertSee('Tidak ditemukan');
    }

    public function test_pratinjau_dokumen_laporan_manajemen(): void
    {
        $this->actingAs($this->kepalaSekolah)->get(route('laporan.manajemen-aset', ['format' => 'pratinjau']))
            ->assertOk()
            ->assertSee('Laporan Manajemen Aset')
            ->assertSee('(diberikan saat dicetak)')
            ->assertSee('Kepala Sekolah');
    }

    public function test_lencana_menu_dan_notifikasi_sesuai_peran(): void
    {
        $this->actingAs($this->sarpras)->post(route('transaksi.pengadaan.store'), $this->dataPengadaan(1000000) + ['aksi' => 'ajukan']);

        // Kepala Sekolah melihat pengadaan yang menunggu persetujuannya.
        $this->actingAs($this->kepalaSekolah)->get(route('dasbor'))
            ->assertOk()
            ->assertSee('Notifikasi: 1 pekerjaan menunggu')
            ->assertSee('pengadaan menunggu persetujuan');

        // Sarpras tidak memiliki izin menyetujui pengadaan sehingga tidak mendapat tugas itu.
        $this->actingAs($this->sarpras)->get(route('dasbor'))
            ->assertOk()
            ->assertDontSee('pengadaan menunggu persetujuan');
    }
}
