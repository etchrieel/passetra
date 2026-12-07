<?php

namespace Tests\Feature;

use App\Enums\JenisJurnal;
use App\Enums\StatusJurnal;
use App\Exceptions\AturanBisnisException;
use App\Models\Jurnal;
use App\Services\JournalService;
use App\Services\Jurnal\BarisJurnal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\SiapkanDataUji;
use Tests\TestCase;

class JournalServiceTest extends TestCase
{
    use RefreshDatabase, SiapkanDataUji;

    private JournalService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataUji();
        $this->service = app(JournalService::class);
    }

    /*
     * Catatan: penjaga "wajib di dalam DB::transaction" (LogicException) tidak
     * dapat diuji di sini karena RefreshDatabase selalu membungkus tes dalam
     * transaksi. Keterikatan jurnal dengan transaksi sumber diuji lewat
     * PengadaanTest::test_bayar_dibatalkan_seluruhnya_bila_akun_bank_belum_diatur.
     */

    public function test_menolak_jurnal_tidak_seimbang(): void
    {
        $aset = $this->buatAset();

        $this->expectException(AturanBisnisException::class);
        $this->expectExceptionMessage('tidak seimbang');

        DB::transaction(fn () => $this->service->bentuk($aset, JenisJurnal::Penyusutan, now(), 'uji', [
            BarisJurnal::debit($this->akunBebanPenyusutan, 10000, 'x'),
            BarisJurnal::kredit($this->akunAkumulasi, 9999, 'y'),
        ]));
    }

    public function test_menolak_jurnal_kurang_dari_dua_baris(): void
    {
        $aset = $this->buatAset();

        $this->expectException(AturanBisnisException::class);

        DB::transaction(fn () => $this->service->bentuk($aset, JenisJurnal::Penyusutan, now(), 'uji', [
            BarisJurnal::debit($this->akunBebanPenyusutan, 10000, 'x'),
        ]));
    }

    public function test_idempotent_satu_jurnal_per_sumber_per_jenis(): void
    {
        $aset = $this->buatAset();
        $baris = [
            BarisJurnal::debit($this->akunBebanPenyusutan, 10000, 'x'),
            BarisJurnal::kredit($this->akunAkumulasi, 10000, 'y'),
        ];

        $pertama = DB::transaction(fn () => $this->service->bentuk($aset, JenisJurnal::Penyusutan, now(), 'uji', $baris));
        $kedua = DB::transaction(fn () => $this->service->bentuk($aset, JenisJurnal::Penyusutan, now(), 'uji', $baris));

        $this->assertSame($pertama->id, $kedua->id);
        $this->assertSame(1, Jurnal::query()->count());
        $this->assertSame(StatusJurnal::Diposting, $pertama->status);
        $this->assertTrue($pertama->seimbang());
        $this->assertSame($aset->getMorphClass(), $pertama->sumber_type);
    }

    public function test_akun_kosong_ditolak_untuk_jenis_selain_perbaikan(): void
    {
        $aset = $this->buatAset();

        $this->expectException(AturanBisnisException::class);
        $this->expectExceptionMessage('belum diatur');

        DB::transaction(fn () => $this->service->bentuk($aset, JenisJurnal::Penyusutan, now(), 'uji', [
            BarisJurnal::debit(null, 10000, 'akun beban penyusutan pada kategori aset "X"'),
            BarisJurnal::kredit($this->akunAkumulasi, 10000, 'y'),
        ]));
    }

    public function test_akun_kosong_untuk_perbaikan_menjadi_draf(): void
    {
        $aset = $this->buatAset();

        $jurnal = DB::transaction(fn () => $this->service->bentuk($aset, JenisJurnal::Perbaikan, now(), 'uji', [
            BarisJurnal::debit(null, 10000, 'akun beban pemeliharaan uji'),
            BarisJurnal::kredit($this->akunBank, 10000, 'y'),
        ]));

        $this->assertSame(StatusJurnal::Draf, $jurnal->status);
        $this->assertFalse($jurnal->akunLengkap());
        $this->assertSame(['akun beban pemeliharaan uji'], $jurnal->akunBelumDiatur());
    }
}
