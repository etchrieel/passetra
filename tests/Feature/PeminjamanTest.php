<?php

namespace Tests\Feature;

use App\Enums\KondisiAset;
use App\Enums\StatusAset;
use App\Enums\StatusPeminjaman;
use App\Models\Peminjaman;
use App\Services\PeminjamanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\SiapkanDataUji;
use Tests\TestCase;

class PeminjamanTest extends TestCase
{
    use RefreshDatabase, SiapkanDataUji;

    private PeminjamanService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataUji();
        $this->service = app(PeminjamanService::class);
    }

    private function data(int $peminjamId, string $mulai, string $tempo): array
    {
        return [
            'peminjam_id' => $peminjamId,
            'keperluan' => 'Uji',
            'tanggal_pinjam' => $mulai,
            'tanggal_jatuh_tempo' => $tempo,
        ];
    }

    public function test_lama_pinjam_maksimal_tiga_hari(): void
    {
        $aset = $this->buatAset();
        $siswa = $this->buatSiswa();

        // 3 hari (inklusif) diterima.
        $ok = $this->service->buat($this->data($siswa->id, now()->toDateString(), now()->addDays(2)->toDateString()), [$aset->id], $this->sarpras);
        $this->assertSame(3, $ok->lamaPinjamHari());

        // 4 hari ditolak, pesan di bawah isian jatuh tempo.
        try {
            $this->service->buat($this->data($siswa->id, now()->addDays(10)->toDateString(), now()->addDays(13)->toDateString()), [$aset->id], $this->sarpras);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('tanggal_jatuh_tempo', $e->errors());
            $this->assertStringContainsString('melebihi batas 3 hari', $e->errors()['tanggal_jatuh_tempo'][0]);
        }
    }

    public function test_aset_tidak_boleh_di_dua_peminjaman_aktif_yang_bertumpuk(): void
    {
        $aset = $this->buatAset();
        $guru = $this->buatGuru();

        $this->service->buat($this->data($guru->id, now()->addDay()->toDateString(), now()->addDays(3)->toDateString()), [$aset->id], $this->sarpras);

        try {
            $this->service->buat($this->data($guru->id, now()->addDays(3)->toDateString(), now()->addDays(4)->toDateString()), [$aset->id], $this->sarpras);
            $this->fail('Seharusnya bentrok.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString($aset->kode, $e->errors()['aset_ids'][0]);
        }

        // Rentang yang tidak bertumpuk diterima.
        $lain = $this->service->buat($this->data($guru->id, now()->addDays(4)->toDateString(), now()->addDays(5)->toDateString()), [$aset->id], $this->sarpras);
        $this->assertSame(StatusPeminjaman::Diajukan, $lain->status);
    }

    public function test_peminjaman_ditolak_tidak_menghalangi_aset(): void
    {
        $aset = $this->buatAset();
        $guru = $this->buatGuru();

        $p = $this->service->buat($this->data($guru->id, now()->toDateString(), now()->addDay()->toDateString()), [$aset->id], $this->sarpras);
        $this->service->tolak($p, 'Alasan uji', $this->sarpras);

        $baru = $this->service->buat($this->data($guru->id, now()->toDateString(), now()->addDay()->toDateString()), [$aset->id], $this->sarpras);
        $this->assertNotNull($baru->id);
    }

    public function test_serah_dan_kembali_mengubah_status_aset(): void
    {
        $aset1 = $this->buatAset();
        $aset2 = $this->buatAset();
        $siswa = $this->buatSiswa();
        $guru = $this->buatGuru();

        $p = $this->service->buat(
            array_merge($this->data($siswa->id, now()->toDateString(), now()->addDays(2)->toDateString()), ['penanggung_jawab_id' => $guru->id]),
            [$aset1->id, $aset2->id],
            $this->sarpras
        );
        $this->assertSame($guru->id, $p->penanggung_jawab_id);

        $this->service->serahkan($p, $this->sarpras);
        $this->assertSame(StatusAset::Dipinjam, $aset1->refresh()->status);

        $detail = $p->detail()->get()->keyBy('aset_id');
        $this->service->kembalikan($p, [
            $detail[$aset1->id]->id => KondisiAset::Baik->value,
            $detail[$aset2->id]->id => KondisiAset::RusakBerat->value,
        ], 'Uji', $this->sarpras);

        $this->assertSame(StatusPeminjaman::SudahDikembalikan, $p->refresh()->status);
        $this->assertSame(StatusAset::Tersedia, $aset1->refresh()->status);
        $this->assertSame(StatusAset::RusakBerat, $aset2->refresh()->status);
        $this->assertSame(KondisiAset::RusakBerat, $aset2->kondisi);
    }

    public function test_tanpa_tahap_persetujuan_diajukan_langsung_diserahkan(): void
    {
        $aset = $this->buatAset();
        $guru = $this->buatGuru();
        $p = $this->service->buat($this->data($guru->id, now()->toDateString(), now()->addDay()->toDateString()), [$aset->id], $this->sarpras);

        $this->assertFalse($p->bolehMenjadi(StatusPeminjaman::Disetujui));
        $this->assertFalse($this->sarpras->can('peminjaman.setujui'));
        $this->assertTrue($this->sarpras->can('serahkan', $p));

        $this->actingAs($this->sarpras)
            ->post(route('transaksi.peminjaman.serahkan', $p))
            ->assertSessionHasNoErrors();

        $this->assertSame(StatusPeminjaman::Dipinjam, $p->refresh()->status);
        $this->assertSame(StatusAset::Dipinjam, $aset->refresh()->status);
        $this->assertNull($p->disetujui_at);
    }

    public function test_terlambat_adalah_keadaan_turunan(): void
    {
        $aset = $this->buatAset();
        $guru = $this->buatGuru();

        $p = $this->service->buat($this->data($guru->id, now()->subDays(5)->toDateString(), now()->subDays(3)->toDateString()), [$aset->id], $this->sarpras);
        $this->service->serahkan($p, $this->sarpras);
        $p->refresh();

        $this->assertSame(StatusPeminjaman::Dipinjam, $p->status);
        $this->assertTrue($p->sedangTerlambat());
        $this->assertSame('Terlambat', $p->statusTampilan()['label']);
        $this->assertSame(1, Peminjaman::query()->terlambat()->count());
    }

    public function test_penanggung_jawab_harus_guru(): void
    {
        $aset = $this->buatAset();
        $siswa = $this->buatSiswa();
        $siswaLain = $this->buatSiswa();

        $this->expectException(ValidationException::class);

        $this->service->buat(
            array_merge($this->data($siswa->id, now()->toDateString(), now()->toDateString()), ['penanggung_jawab_id' => $siswaLain->id]),
            [$aset->id],
            $this->sarpras
        );
    }

    public function test_tanggal_pinjam_tidak_boleh_sebelum_hari_ini(): void
    {
        $aset = $this->buatAset();
        $guru = $this->buatGuru();
        $data = fn (string $pinjam, string $tempo) => [
            'peminjam_id' => $guru->id, 'keperluan' => 'Uji', 'aset_ids' => [$aset->id],
            'tanggal_pinjam' => $pinjam, 'tanggal_jatuh_tempo' => $tempo,
        ];

        $this->actingAs($this->sarpras)
            ->post(route('transaksi.peminjaman.store'), $data(now()->subDay()->toDateString(), now()->toDateString()))
            ->assertSessionHasErrors('tanggal_pinjam');
        $this->assertStringStartsWith('Tanggal pinjam tidak boleh sebelum tanggal hari ini', session('errors')->first('tanggal_pinjam'));
        $this->assertSame(0, Peminjaman::query()->count());

        $this->post(route('transaksi.peminjaman.store'), $data(now()->toDateString(), now()->toDateString()))
            ->assertSessionHasNoErrors();

        // Pengajuan lama bertanggal kemarin: boleh diubah selama tanggal pinjam tidak diganti ke tanggal lampau lain.
        $lama = Peminjaman::query()->sole();
        $lama->forceFill(['tanggal_pinjam' => now()->subDay()->toDateString()])->save();
        $this->put(route('transaksi.peminjaman.update', $lama), $data(now()->subDay()->toDateString(), now()->toDateString()))
            ->assertSessionDoesntHaveErrors('tanggal_pinjam');
        $this->put(route('transaksi.peminjaman.update', $lama), $data(now()->subDays(2)->toDateString(), now()->toDateString()))
            ->assertSessionHasErrors('tanggal_pinjam');
    }

    public function test_form_http_menolak_lama_pinjam_berlebih(): void
    {
        $aset = $this->buatAset();
        $guru = $this->buatGuru();

        $this->actingAs($this->sarpras)
            ->post(route('transaksi.peminjaman.store'), [
                'peminjam_id' => $guru->id,
                'keperluan' => 'Uji',
                'tanggal_pinjam' => now()->toDateString(),
                'tanggal_jatuh_tempo' => now()->addDays(5)->toDateString(),
                'aset_ids' => [$aset->id],
            ])
            ->assertSessionHasErrors('tanggal_jatuh_tempo');

        $this->assertSame(0, Peminjaman::query()->count());
    }
}
