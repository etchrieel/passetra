<?php

namespace Tests\Concerns;

use App\Enums\AsalAset;
use App\Enums\KondisiAset;
use App\Enums\Peran;
use App\Enums\SaldoNormal;
use App\Enums\TipeAkun;
use App\Models\Akun;
use App\Models\Aset;
use App\Models\KategoriAset;
use App\Models\Peminjam;
use App\Models\Ruangan;
use App\Models\SumberDana;
use App\Models\User;
use Database\Seeders\PeranDanIzinSeeder;
use Illuminate\Support\Facades\Auth;

/**
 * Data uji FIKTIF untuk tes fitur.
 */
trait SiapkanDataUji
{
    protected User $sarpras;

    protected User $kepalaSekolah;

    protected Akun $akunBank;

    protected Akun $akunAset;

    protected Akun $akunAkumulasi;

    protected Akun $akunBebanPenyusutan;

    protected Akun $akunBebanPemeliharaan;

    protected Akun $akunKerugian;

    protected KategoriAset $kategoriLengkap;

    protected KategoriAset $kategoriTanpaBeban;

    protected SumberDana $sumberDana;

    protected Ruangan $ruangan;

    protected function siapkanDataUji(): void
    {
        $this->seed(PeranDanIzinSeeder::class);

        $this->sarpras = User::factory()->create(['username' => 'uji.sarpras']);
        $this->sarpras->assignRole(Peran::Sarpras->value);
        $this->kepalaSekolah = User::factory()->create(['username' => 'uji.kepsek']);
        $this->kepalaSekolah->assignRole(Peran::KepalaSekolah->value);
        Auth::setUser($this->sarpras);

        $this->akunBank = Akun::factory()->tipe(TipeAkun::Aset, 'Bank Uji')->create();
        $this->akunAset = Akun::factory()->tipe(TipeAkun::Aset, 'Aset Tetap Uji')->create();
        $this->akunAkumulasi = Akun::factory()->tipe(TipeAkun::Aset, 'Akumulasi Uji')->create(['saldo_normal' => SaldoNormal::Kredit]);
        $this->akunBebanPenyusutan = Akun::factory()->tipe(TipeAkun::Beban, 'Beban Penyusutan Uji')->create();
        $this->akunBebanPemeliharaan = Akun::factory()->tipe(TipeAkun::Beban, 'Beban Pemeliharaan Uji')->create();
        $this->akunKerugian = Akun::factory()->tipe(TipeAkun::Beban, 'Kerugian Penghapusan Uji')->create();

        $akunLengkap = [
            'akun_aset_id' => $this->akunAset->id,
            'akun_akumulasi_id' => $this->akunAkumulasi->id,
            'akun_beban_penyusutan_id' => $this->akunBebanPenyusutan->id,
            'akun_beban_pemeliharaan_id' => $this->akunBebanPemeliharaan->id,
            'akun_kerugian_penghapusan_id' => $this->akunKerugian->id,
        ];

        $this->kategoriLengkap = KategoriAset::factory()->create(array_merge($akunLengkap, ['kode' => 'LKP', 'umur_ekonomis_bulan' => 12]));
        $this->kategoriTanpaBeban = KategoriAset::factory()->create(array_merge($akunLengkap, [
            'kode' => 'TBB',
            'umur_ekonomis_bulan' => 12,
            'akun_beban_pemeliharaan_id' => null,
        ]));

        $this->sumberDana = SumberDana::factory()->create([
            'kode' => 'SD-UJI',
            'akun_bank_id' => $this->akunBank->id,
            'saldo' => 100000000,
        ]);

        $this->ruangan = Ruangan::factory()->create();
    }

    /** Aset lama uji dengan nilai yang mudah dihitung. */
    protected function buatAset(array $atribut = []): Aset
    {
        return Aset::factory()->create(array_merge([
            'kategori_aset_id' => $this->kategoriLengkap->id,
            'ruangan_id' => $this->ruangan->id,
            'asal' => AsalAset::SaldoAwal,
            'tanggal_perolehan' => now()->subYear()->startOfMonth()->toDateString(),
            'tanggal_saldo_awal' => now()->startOfMonth()->subMonths(2)->endOfMonth()->toDateString(),
            'nilai_perolehan' => 1200000,
            'nilai_residu' => 0,
            'umur_ekonomis_bulan' => 12,
            'akumulasi_penyusutan_awal' => 0,
            'kondisi' => KondisiAset::Baik,
        ], $atribut));
    }

    protected function buatSiswa(): Peminjam
    {
        return Peminjam::factory()->siswa()->create();
    }

    protected function buatGuru(): Peminjam
    {
        return Peminjam::factory()->guru()->create();
    }
}
