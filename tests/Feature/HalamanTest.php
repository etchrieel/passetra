<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Aset;
use App\Models\Jurnal;
use App\Models\Peminjam;
use App\Models\Peminjaman;
use App\Models\Pengadaan;
use App\Models\Penghapusan;
use App\Models\Perbaikan;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Uji asap: setiap halaman GET dapat dirender (dengan data demo dan dalam
 * keadaan kosong) untuk kedua peran, tanpa galat Blade.
 */
class HalamanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    /** @return array<int, string> */
    private function halamanDaftar(): array
    {
        return [
            route('dasbor'),
            route('master.aset.index'), route('master.aset.create'),
            route('master.kategori-aset.index'), route('master.kategori-aset.create'),
            route('master.ruangan.index'), route('master.ruangan.create'),
            route('master.peminjam.index'), route('master.peminjam.create'),
            route('master.sumber-dana.index'), route('master.sumber-dana.create'),
            route('master.akun.index'), route('master.akun.create'),
            route('master.impor.form', 'peminjam'), route('master.impor.form', 'aset'),
            route('transaksi.pengadaan.index'), route('transaksi.pengadaan.create'),
            route('transaksi.peminjaman.index'), route('transaksi.peminjaman.create'),
            route('transaksi.peminjaman.index', ['status' => 'terlambat']),
            route('transaksi.perbaikan.index'), route('transaksi.perbaikan.create'),
            route('transaksi.penyusutan.index'),
            route('transaksi.penghapusan.index'), route('transaksi.penghapusan.rekomendasi'), route('transaksi.penghapusan.create'),
            route('jurnal.index'),
            route('password.ganti'),
        ];
    }

    public function test_halaman_kosong_menampilkan_langkah_pertama(): void
    {
        $this->seed(PeranDanIzinSeeder::class);
        $sarpras = User::factory()->create();
        $sarpras->assignRole(Peran::Sarpras->value);

        foreach ($this->halamanDaftar() as $url) {
            $this->actingAs($sarpras)->get($url)->assertOk();
        }

        $this->actingAs($sarpras)->get(route('master.aset.index'))
            ->assertSee('Belum ada aset')
            ->assertSee('Tambah aset pertama');
        $this->actingAs($sarpras)->get(route('master.aset.index', ['cari' => 'xyz']))
            ->assertSee('Tidak ada hasil untuk filter ini');
    }

    public function test_semua_halaman_dengan_data_demo_untuk_kedua_peran(): void
    {
        $this->seed(DemoSeeder::class);
        $sarpras = User::role(Peran::Sarpras->value)->firstOrFail();
        $kepsek = User::role(Peran::KepalaSekolah->value)->firstOrFail();

        $detail = [
            route('master.aset.show', Aset::query()->first()),
            route('master.aset.edit', Aset::query()->first()),
            route('master.peminjam.show', Peminjam::query()->first()),
            route('master.peminjam.edit', Peminjam::query()->first()),
            route('master.kategori-aset.edit', \App\Models\KategoriAset::query()->first()),
        ];
        foreach (Pengadaan::query()->get() as $p) {
            $detail[] = route('transaksi.pengadaan.show', $p);
        }
        foreach (Peminjaman::query()->get() as $p) {
            $detail[] = route('transaksi.peminjaman.show', $p);
        }
        foreach (Perbaikan::query()->get() as $p) {
            $detail[] = route('transaksi.perbaikan.show', $p);
        }
        foreach (Penghapusan::query()->get() as $p) {
            $detail[] = route('transaksi.penghapusan.show', $p);
        }
        $detail[] = route('jurnal.show', Jurnal::query()->first());
        $detail[] = route('jurnal.show', Jurnal::query()->draf()->firstOrFail());
        $detail[] = route('transaksi.pengadaan.edit', Pengadaan::query()->where('status', 'draf')->firstOrFail());
        $detail[] = route('transaksi.peminjaman.edit', Peminjaman::query()->where('status', 'diajukan')->firstOrFail());

        foreach (array_merge($this->halamanDaftar(), $detail) as $url) {
            $this->actingAs($sarpras)->get($url)->assertOk();
        }

        // Kepala Sekolah: halaman baca + log aktivitas; formulir tambah ditolak.
        $this->actingAs($kepsek)->get(route('log-aktivitas.index'))->assertOk();
        $this->actingAs($kepsek)->get(route('transaksi.pengadaan.show', Pengadaan::query()->where('status', 'diajukan')->firstOrFail()))
            ->assertOk()->assertSee('Keputusan Kepala Sekolah');
        $this->actingAs($kepsek)->get(route('transaksi.penghapusan.show', Penghapusan::query()->where('status', 'diusulkan')->firstOrFail()))
            ->assertOk()->assertSee('Setujui penghapusan');
        $this->actingAs($kepsek)->get(route('master.aset.create'))->assertForbidden();
        $this->actingAs($sarpras)->get(route('log-aktivitas.index'))->assertForbidden();
    }

    public function test_login_dan_wajib_ganti_kata_sandi(): void
    {
        $this->seed(PeranDanIzinSeeder::class);
        $user = User::factory()->create(['username' => 'uji.awal', 'password' => 'SandiAwal123', 'wajib_ganti_password' => true]);
        $user->assignRole(Peran::Sarpras->value);

        $this->get(route('login'))->assertOk();
        $this->post(route('login.simpan'), ['username' => 'uji.awal', 'password' => 'salah'])
            ->assertSessionHasErrors('username');

        $this->post(route('login.simpan'), ['username' => 'uji.awal', 'password' => 'SandiAwal123'])
            ->assertRedirect(route('dasbor'));
        $this->get(route('dasbor'))->assertRedirect(route('password.ganti'));

        $this->put(route('password.ganti.simpan'), [
            'password_lama' => 'SandiAwal123',
            'password' => 'SandiBaru456',
            'password_confirmation' => 'SandiBaru456',
        ])->assertRedirect(route('dasbor'));

        $this->get(route('dasbor'))->assertOk();
    }
}
