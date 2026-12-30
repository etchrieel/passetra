<?php

namespace Tests\Feature;

use App\Enums\AsalAset;
use App\Enums\StatusJurnal;
use App\Enums\StatusPengadaan;
use App\Exceptions\AturanBisnisException;
use App\Exceptions\TransisiStatusTidakSah;
use App\Models\Jurnal;
use App\Models\Pengadaan;
use App\Services\PengadaanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanDataUji;
use Tests\TestCase;

class PengadaanTest extends TestCase
{
    use RefreshDatabase, SiapkanDataUji;

    private PengadaanService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataUji();
        $this->service = app(PengadaanService::class);
    }

    private function buatPengadaan(): Pengadaan
    {
        return $this->service->buat([
            'tanggal' => now()->subDays(5)->toDateString(),
            'unit_pemohon' => 'Unit Uji',
            'keperluan' => 'Keperluan uji',
            'sumber_dana_id' => $this->sumberDana->id,
        ], [
            ['kategori_aset_id' => $this->kategoriLengkap->id, 'nama_barang' => 'Barang A', 'jumlah' => 2, 'harga_satuan' => 1000000],
            ['kategori_aset_id' => $this->kategoriTanpaBeban->id, 'nama_barang' => 'Barang B', 'jumlah' => 1, 'harga_satuan' => 3000000],
        ], $this->sarpras);
    }

    public function test_alur_lengkap_membuat_aset_per_unit_dan_jurnal_seimbang(): void
    {
        $pengadaan = $this->buatPengadaan();
        $this->assertSame(StatusPengadaan::Draf, $pengadaan->status);
        $this->assertSame('5000000.00', $pengadaan->total);

        $this->service->ajukan($pengadaan);
        $this->service->setujui($pengadaan, $this->kepalaSekolah);
        $aset = $this->service->terimaBarang($pengadaan, now()->subDays(2)->toDateString(), $this->sarpras);

        // Barang sama = satu baris dengan jumlah; setiap unit menjadi satu aset.
        $this->assertCount(3, $aset);
        $this->assertSame(3, $aset->pluck('kode')->unique()->count());
        $this->assertTrue($aset->every(fn ($a) => $a->asal === AsalAset::Pengadaan));
        $this->assertStringStartsWith('LKP.', $aset->first()->kode);

        $jurnal = $this->service->bayar($pengadaan, now()->subDay()->toDateString(), 'BKT-1', $this->sarpras);

        $this->assertSame(StatusPengadaan::SudahDibayar, $pengadaan->refresh()->status);
        $this->assertSame(StatusJurnal::Diposting, $jurnal->status);
        $this->assertTrue($jurnal->seimbang());
        $this->assertSame('5000000.00', $jurnal->total_debit);
        $this->assertSame('5000000.00', (string) $jurnal->detail->where('akun_id', $this->akunBank->id)->first()->kredit);
        $this->assertSame('5000000.00', number_format((float) $jurnal->detail->where('akun_id', $this->akunAset->id)->sum('debit'), 2, '.', ''));
    }

    public function test_pengajuan_ditolak_bila_saldo_sumber_dana_kurang(): void
    {
        $this->sumberDana->update(['saldo' => 1000000]);
        $pengadaan = $this->buatPengadaan();

        try {
            $this->service->ajukan($pengadaan);
            $this->fail('Seharusnya ditolak karena saldo kurang.');
        } catch (AturanBisnisException $e) {
            $this->assertSame('sumber_dana_id', $e->isian);
            $this->assertStringContainsString('kurang dari total pengadaan', $e->getMessage());
        }

        $this->assertSame(StatusPengadaan::Draf, $pengadaan->refresh()->status);
    }

    public function test_bayar_dibatalkan_seluruhnya_bila_akun_bank_belum_diatur(): void
    {
        $pengadaan = $this->buatPengadaan();
        $this->service->ajukan($pengadaan);
        $this->service->setujui($pengadaan, $this->kepalaSekolah);
        $this->service->terimaBarang($pengadaan, now()->toDateString(), $this->sarpras);
        $this->sumberDana->update(['akun_bank_id' => null]);

        try {
            $this->service->bayar($pengadaan, now()->toDateString(), null, $this->sarpras);
            $this->fail('Seharusnya gagal karena akun bank belum diatur.');
        } catch (AturanBisnisException $e) {
            $this->assertStringContainsString('akun bank/kas pada sumber dana', $e->getMessage());
        }

        // Gagal satu, batal semua: status tidak berubah dan tidak ada jurnal.
        $this->assertSame(StatusPengadaan::BarangDiterima, $pengadaan->refresh()->status);
        $this->assertSame(0, Jurnal::query()->count());
    }

    public function test_status_tidak_dapat_diubah_langsung_maupun_melompat(): void
    {
        $pengadaan = $this->buatPengadaan();

        $this->expectException(TransisiStatusTidakSah::class);
        $pengadaan->transisiKe(StatusPengadaan::SudahDibayar);
    }

    public function test_ubah_status_langsung_ditolak(): void
    {
        $pengadaan = $this->buatPengadaan();
        $pengadaan->status = StatusPengadaan::Disetujui;

        $this->expectException(TransisiStatusTidakSah::class);
        $pengadaan->save();
    }

    public function test_hanya_kepala_sekolah_yang_dapat_menyetujui(): void
    {
        $pengadaan = $this->buatPengadaan();
        $this->service->ajukan($pengadaan);

        $this->actingAs($this->sarpras)
            ->post(route('transaksi.pengadaan.setujui', $pengadaan))
            ->assertForbidden();

        $this->actingAs($this->kepalaSekolah)
            ->post(route('transaksi.pengadaan.setujui', $pengadaan))
            ->assertRedirect(route('transaksi.pengadaan.show', $pengadaan));

        $this->assertSame(StatusPengadaan::Disetujui, $pengadaan->refresh()->status);
    }

    public function test_pengadaan_belum_dikonfirmasi_kepsek_dapat_dihapus(): void
    {
        // Draf dapat dihapus Sarpras.
        $draf = $this->buatPengadaan();
        $this->actingAs($this->sarpras)
            ->delete(route('transaksi.pengadaan.destroy', $draf))
            ->assertRedirect(route('transaksi.pengadaan.index'));
        $this->assertDatabaseMissing('pengadaan', ['id' => $draf->id]);

        // Diajukan (belum dikonfirmasi Kepsek) juga dapat dihapus Sarpras.
        $diajukan = $this->buatPengadaan();
        $this->service->ajukan($diajukan);

        // Kepala Sekolah tidak menghapus, melainkan menyetujui/menolak.
        $this->actingAs($this->kepalaSekolah)
            ->delete(route('transaksi.pengadaan.destroy', $diajukan))
            ->assertForbidden();

        $this->actingAs($this->sarpras)
            ->delete(route('transaksi.pengadaan.destroy', $diajukan))
            ->assertRedirect(route('transaksi.pengadaan.index'));
        $this->assertDatabaseMissing('pengadaan', ['id' => $diajukan->id]);
        $this->assertDatabaseMissing('pengadaan_detail', ['pengadaan_id' => $diajukan->id]);
    }

    public function test_pengadaan_sudah_dikonfirmasi_kepsek_tidak_dapat_dihapus(): void
    {
        $disetujui = $this->buatPengadaan();
        $this->service->ajukan($disetujui);
        $this->service->setujui($disetujui, $this->kepalaSekolah);

        $this->actingAs($this->sarpras)
            ->delete(route('transaksi.pengadaan.destroy', $disetujui))
            ->assertForbidden();

        try {
            $this->service->hapus($disetujui);
            $this->fail('Pengadaan yang sudah disetujui seharusnya tidak dapat dihapus.');
        } catch (AturanBisnisException $e) {
            $this->assertStringContainsString('tidak dapat dihapus', $e->getMessage());
        }

        $ditolak = $this->buatPengadaan();
        $this->service->ajukan($ditolak);
        $this->service->tolak($ditolak, 'Belum prioritas', $this->kepalaSekolah);

        $this->actingAs($this->sarpras)
            ->delete(route('transaksi.pengadaan.destroy', $ditolak))
            ->assertForbidden();
    }

    public function test_hapus_pengadaan_memakai_ulang_id_dan_nomor_pada_input_berikutnya(): void
    {
        $pertama = $this->buatPengadaan();
        $kedua = $this->buatPengadaan();
        $idKedua = $kedua->id;
        $nomorKedua = $kedua->nomor;

        // Hapus pengadaan terakhir: input berikutnya mendapat ID dan nomor yang sama persis.
        $this->service->hapus($kedua);
        $pengganti = $this->buatPengadaan();

        $this->assertSame($idKedua, $pengganti->id);
        $this->assertSame($nomorKedua, $pengganti->nomor);

        // Hapus pengadaan di tengah (pertama): input berikutnya mengisi celah pertama tanpa tabrakan.
        $idPertama = $pertama->id;
        $nomorPertama = $pertama->nomor;
        $this->service->hapus($pertama);
        $penggantiPertama = $this->buatPengadaan();

        $this->assertSame($idPertama, $penggantiPertama->id);
        $this->assertSame($nomorPertama, $penggantiPertama->nomor);
    }

    public function test_form_menampilkan_kesalahan_di_bawah_isian(): void
    {
        $this->actingAs($this->sarpras)
            ->from(route('transaksi.pengadaan.create'))
            ->post(route('transaksi.pengadaan.store'), [
                'tanggal' => now()->toDateString(),
                'unit_pemohon' => 'Unit Uji',
                'keperluan' => 'Uji',
                'sumber_dana_id' => $this->sumberDana->id,
                'baris' => [['kategori_aset_id' => $this->kategoriLengkap->id, 'nama_barang' => 'X', 'jumlah' => 1, 'harga_satuan' => 0]],
            ])
            ->assertRedirect(route('transaksi.pengadaan.create'))
            ->assertSessionHasErrors(['baris.0.harga_satuan' => 'Harga satuan baris 1 harus lebih dari 0. Isi harga per unit dalam rupiah.']);
    }
}
