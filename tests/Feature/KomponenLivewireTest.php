<?php

namespace Tests\Feature;

use App\Livewire\FormPengadaan;
use App\Livewire\FormPeminjaman;
use App\Livewire\FormSelesaikanPerbaikan;
use App\Services\PeminjamanService;
use App\Services\PerbaikanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\SiapkanDataUji;
use Tests\TestCase;

class KomponenLivewireTest extends TestCase
{
    use RefreshDatabase, SiapkanDataUji;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataUji();
        $this->actingAs($this->sarpras);
    }

    public function test_form_pengadaan_menghitung_subtotal_dan_total(): void
    {
        Livewire::test(FormPengadaan::class)
            ->set('baris.0.jumlah', '3')
            ->set('baris.0.harga_satuan', '1500000')
            ->call('tambahBaris')
            ->set('baris.1.jumlah', '2')
            ->set('baris.1.harga_satuan', '250000.50')
            ->assertSet('baris.1.jumlah', '2')
            ->assertSee('4.500.000')
            ->assertSee('Rp 5.000.001')
            ->call('hapusBaris', 1)
            ->assertCount('baris', 1);
    }

    public function test_form_pengadaan_memulihkan_isian_setelah_validasi_gagal(): void
    {
        $this->withoutVite();

        // Kirim formulir tidak lengkap → redirect kembali ke formulir dengan input lama.
        $halaman = $this->from(route('transaksi.pengadaan.create'))
            ->followingRedirects()
            ->post(route('transaksi.pengadaan.store'), [
                'baris' => [['jumlah' => '3', 'harga_satuan' => '1777000', 'nama_barang' => 'Barang Uji Pulih']],
            ]);

        // State komponen (snapshot Livewire) memuat isian pengguna, bukan nilai bawaan.
        $halaman->assertOk()
            ->assertSee('Barang Uji Pulih', false)
            ->assertSee('1777000', false)
            ->assertSee('Rp 5.331.000')
            ->assertSee('Unit pemohon wajib diisi');
    }

    public function test_form_peminjaman_tidak_menawarkan_aset_yang_bentrok(): void
    {
        $bebas = $this->buatAset(['nama' => 'Aset Bebas Uji']);
        $terpakai = $this->buatAset(['nama' => 'Aset Terpakai Uji']);
        $guru = $this->buatGuru();

        app(PeminjamanService::class)->buat([
            'peminjam_id' => $guru->id, 'keperluan' => 'Uji',
            'tanggal_pinjam' => now()->toDateString(), 'tanggal_jatuh_tempo' => now()->addDay()->toDateString(),
        ], [$terpakai->id], $this->sarpras);

        $komponen = Livewire::test(FormPeminjaman::class)
            ->set('jenis', 'guru')
            ->set('tanggal_pinjam', now()->toDateString())
            ->set('tanggal_jatuh_tempo', now()->addDay()->toDateString());

        $tersedia = $komponen->instance()->asetTersedia->pluck('id')->all();
        $this->assertContains($bebas->id, $tersedia);
        $this->assertNotContains($terpakai->id, $tersedia);

        $komponen->call('tambahAset', $bebas->id)->assertSet('aset_ids', [$bebas->id]);
        $this->assertSame(3, $komponen->instance()->lamaMaksimal);
    }

    public function test_pratinjau_jurnal_perbaikan_menunjukkan_draf_bila_akun_kosong(): void
    {
        $aset = $this->buatAset(['kategori_aset_id' => $this->kategoriTanpaBeban->id]);
        $service = app(PerbaikanService::class);
        $p = $service->lapor(['aset_id' => $aset->id, 'tanggal_lapor' => now()->toDateString(), 'keluhan' => 'Uji'], $this->sarpras);
        $service->kirimKeTeknisi($p, 'Bengkel Uji', now()->toDateString());

        Livewire::test(FormSelesaikanPerbaikan::class, ['perbaikan' => $p->refresh()])
            ->assertSee('Biaya 0: tidak ada jurnal')
            ->set('biaya', '200000')
            ->set('sumber_dana_id', (string) $this->sumberDana->id)
            ->assertSee('akan disimpan sebagai')
            ->assertSee('Belum diatur: akun beban pemeliharaan dan perbaikan');
    }
}
