<?php

/*
|==========================================================================
|  PERHATIAN — SELURUH DATA DI BERKAS INI FIKTIF
|==========================================================================
|  DemoSeeder HANYA untuk pengujian/pengembangan. JANGAN dijalankan di
|  server sekolah. Semua nama orang, nomor induk, kode akun, saldo, aset,
|  dan transaksi dibuat acak oleh Faker dan TIDAK mewakili data
|  SMA Pasundan 4 Bandung.
|
|  Menjalankan:
|    php artisan migrate:fresh --seed            (data sistem)
|    php artisan db:seed --class=DemoSeeder      (tambahan data fiktif)
|
|  Seeder menolak berjalan bila APP_ENV=production.
|
|  Status yang membentuk jurnal (pengadaan Sudah dibayar, perbaikan
|  selesai berbiaya, penyusutan, penghapusan Disetujui) dibuat MELALUI
|  SERVICE agar jurnalnya terbentuk dengan aturan yang sama dengan
|  aplikasi, termasuk satu jurnal perbaikan berstatus Draf (kategori
|  tanpa akun beban pemeliharaan).
|==========================================================================
*/

namespace Database\Seeders;

use App\Enums\AsalAset;
use App\Enums\KondisiAset;
use App\Enums\Peran;
use App\Enums\SaldoNormal;
use App\Enums\StatusAset;
use App\Enums\StatusPeminjaman;
use App\Enums\StatusPengadaan;
use App\Enums\StatusPenghapusan;
use App\Enums\StatusPerbaikan;
use App\Enums\TipeAkun;
use App\Models\Akun;
use App\Models\Aset;
use App\Models\KategoriAset;
use App\Models\Peminjam;
use App\Models\Peminjaman;
use App\Models\Pengadaan;
use App\Models\PengadaanDetail;
use App\Models\Penghapusan;
use App\Models\Perbaikan;
use App\Models\Ruangan;
use App\Models\SumberDana;
use App\Models\User;
use App\Services\PengadaanService;
use App\Services\PenghapusanService;
use App\Services\PenilaiPenghapusanService;
use App\Services\PenomoranService;
use App\Services\PenyusutanService;
use App\Services\PerbaikanService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class DemoSeeder extends Seeder
{
    private PenomoranService $penomoran;

    private User $sarpras;

    private User $kepalaSekolah;

    public function run(PenomoranService $penomoran): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('DemoSeeder berisi data fiktif dan tidak boleh dijalankan saat APP_ENV=production.');
        }

        $this->penomoran = $penomoran;

        $this->call([PeranDanIzinSeeder::class, PenomoranSeeder::class]);

        DB::transaction(function () {
            $this->siapkanPengguna();

            $akun = $this->buatAkun();
            $sumberDana = $this->buatSumberDana($akun['bank']);
            $ruangan = Ruangan::factory()->count(6)->create();
            $kategori = $this->buatKategori($akun);
            $peminjam = $this->buatPeminjam();
            $aset = $this->buatAsetLama($kategori, $ruangan, $sumberDana);

            $this->buatPengadaan($kategori['lengkap'], $ruangan, $sumberDana);

            // Kumpulan aset dipisah agar tidak ada aset yang dipakai dua transaksi.
            $acak = $aset->shuffle()->values();
            $this->buatPeminjaman($acak->slice(0, 14)->values(), $peminjam);
            $this->buatPerbaikanDanPenghapusan($acak->slice(14, 4)->values(), $kategori['tanpa_beban_pemeliharaan']);

            // Transaksi yang membentuk jurnal — lewat service.
            $this->buatTransaksiBerjurnal($kategori, $ruangan, $sumberDana);
        });

        $this->command?->info('DemoSeeder selesai. Seluruh data yang dibuat FIKTIF.');
    }

    /* ------------------------------------------------------------------ */

    private function siapkanPengguna(): void
    {
        $this->sarpras = User::role(Peran::Sarpras->value)->first() ?? $this->buatPenggunaDemo('demo.sarpras', Peran::Sarpras);
        $this->kepalaSekolah = User::role(Peran::KepalaSekolah->value)->first() ?? $this->buatPenggunaDemo('demo.kepsek', Peran::KepalaSekolah);

        // Agar log aktivitas & jurnal mencatat pengguna (data demo).
        Auth::setUser($this->sarpras);
    }

    /**
     * @param  array<string, mixed>  $kategori
     */
    private function buatTransaksiBerjurnal(array $kategori, Collection $ruangan, Collection $sumberDana): void
    {
        $pengadaanService = app(PengadaanService::class);
        $perbaikanService = app(PerbaikanService::class);
        $penghapusanService = app(PenghapusanService::class);
        $penilai = app(PenilaiPenghapusanService::class);
        $hariIni = Carbon::today();

        // 1) Pengadaan sampai Sudah dibayar (jurnal Dr Aset / Kr Bank).
        $dana = $sumberDana->first();
        $dana->forceFill(['saldo' => max((float) $dana->saldo, 50000000)])->save();
        $pengadaan = $pengadaanService->buat([
            'tanggal' => $hariIni->copy()->subDays(12)->toDateString(),
            'unit_pemohon' => 'Unit Demo Laboratorium',
            'keperluan' => 'Keperluan demo: pengadaan yang sudah dibayar.',
            'sumber_dana_id' => $dana->id,
            'nama_penyedia' => 'Penyedia Demo Z',
        ], [
            ['kategori_aset_id' => $kategori['lengkap'][0]->id, 'ruangan_id' => $ruangan->first()->id, 'nama_barang' => 'Barang Dibayar Demo A', 'jumlah' => 2, 'harga_satuan' => 2500000],
            ['kategori_aset_id' => $kategori['lengkap'][1]->id, 'ruangan_id' => $ruangan->last()->id, 'nama_barang' => 'Barang Dibayar Demo B', 'jumlah' => 1, 'harga_satuan' => 4000000],
        ], $this->sarpras);
        $pengadaanService->ajukan($pengadaan);
        $pengadaanService->setujui($pengadaan, $this->kepalaSekolah);
        $pengadaanService->terimaBarang($pengadaan, $hariIni->copy()->subDays(8)->toDateString(), $this->sarpras);
        $pengadaanService->bayar($pengadaan, $hariIni->copy()->subDays(6)->toDateString(), 'BKT-DEMO-001', $this->sarpras);

        // 2) Penyusutan tiga bulan terakhir (aset lama mulai setelah tanggal saldo awal).
        $penyusutan = app(PenyusutanService::class);
        foreach ([3, 2, 1] as $mundur) {
            $hasil = $penyusutan->jalankan($hariIni->copy()->startOfMonth()->subMonths($mundur)->format('Y-m'), $this->sarpras);
            $this->command?->info($hasil->ringkasan());
        }

        // 3) Perbaikan selesai berbiaya: satu jurnal Diposting, satu jurnal DRAF.
        $asetLengkap = $this->asetBaru($kategori['lengkap'][2], $ruangan, $sumberDana);
        $p1 = $perbaikanService->lapor(['aset_id' => $asetLengkap->id, 'tanggal_lapor' => $hariIni->copy()->subDays(9)->toDateString(), 'pelapor' => 'Pelapor Demo', 'keluhan' => 'Keluhan demo: tidak menyala.'], $this->sarpras);
        $perbaikanService->kirimKeTeknisi($p1, 'Bengkel Demo Q', $hariIni->copy()->subDays(8)->toDateString());
        $perbaikanService->selesai($p1, ['tanggal_selesai' => $hariIni->copy()->subDays(4)->toDateString(), 'biaya' => 350000, 'sumber_dana_id' => $dana->id, 'hasil' => 'Diganti komponen (demo).', 'kondisi_setelah' => KondisiAset::Baik->value], $this->sarpras);

        $asetTanpaBeban = $this->asetBaru($kategori['tanpa_beban_pemeliharaan'], $ruangan, $sumberDana);
        $p2 = $perbaikanService->lapor(['aset_id' => $asetTanpaBeban->id, 'tanggal_lapor' => $hariIni->copy()->subDays(7)->toDateString(), 'pelapor' => 'Pelapor Demo', 'keluhan' => 'Keluhan demo: kabel putus.'], $this->sarpras);
        $perbaikanService->kirimKeTeknisi($p2, 'Bengkel Demo R', $hariIni->copy()->subDays(6)->toDateString());
        $perbaikanService->selesai($p2, ['tanggal_selesai' => $hariIni->copy()->subDays(2)->toDateString(), 'biaya' => 150000, 'sumber_dana_id' => $dana->id, 'hasil' => 'Kabel diganti (demo).', 'kondisi_setelah' => KondisiAset::Baik->value], $this->sarpras);

        // 4) Skor rekomendasi untuk semua aset yang dapat dihapus.
        Aset::query()->whereIn('status', [StatusAset::Tersedia->value, StatusAset::RusakBerat->value])
            ->each(fn (Aset $a) => $penilai->nilai($a, $this->sarpras));

        Penghapusan::query()->whereNull('rekomendasi_penghapusan_id')->each(function (Penghapusan $usulan) {
            $usulan->forceFill(['rekomendasi_penghapusan_id' => $usulan->aset->rekomendasiTerakhir?->id])->save();
        });

        // 5) Penghapusan disetujui Kepala Sekolah (jurnal Dr Akumulasi, Dr Kerugian / Kr Aset).
        $asetDihapus = $this->asetBaru($kategori['lengkap'][0], $ruangan, $sumberDana, KondisiAset::RusakBerat);
        $rekomendasi = $penilai->nilai($asetDihapus, $this->sarpras);
        $usulan = $penghapusanService->usulkan([
            'aset_id' => $asetDihapus->id,
            'tanggal_usul' => $hariIni->copy()->subDays(5)->toDateString(),
            'alasan' => 'Alasan demo: rusak berat dan sudah melewati umur ekonomis.',
            'rekomendasi_penghapusan_id' => $rekomendasi->id,
        ], $this->sarpras);
        Auth::setUser($this->kepalaSekolah);
        $penghapusanService->setujui($usulan, $hariIni->copy()->subDays(3)->toDateString(), 'Disetujui (demo).', $this->kepalaSekolah);
        Auth::setUser($this->sarpras);
    }

    /** Aset lama baru (bebas transaksi) untuk skenario demo. */
    private function asetBaru(KategoriAset $kategori, Collection $ruangan, Collection $sumberDana, KondisiAset $kondisi = KondisiAset::Baik): Aset
    {
        $aset = Aset::factory()->denganAkumulasiOtomatis()->make([
            'kategori_aset_id' => $kategori->id,
            'ruangan_id' => $ruangan->random()->id,
            'sumber_dana_id' => $sumberDana->random()->id,
            'umur_ekonomis_bulan' => $kategori->umur_ekonomis_bulan,
            'kondisi' => $kondisi,
            'dibuat_oleh' => $this->sarpras->id,
        ]);
        $aset->kode = $this->penomoran->berikutnya('aset', $aset->tanggal_perolehan, ['KATEGORI' => $kategori->kode]);
        $aset->save();

        return $aset;
    }

    private function buatPenggunaDemo(string $username, Peran $peran): User
    {
        $sandi = Str::password(14, symbols: false);

        $user = User::factory()->create([
            'name' => 'Pengguna Demo '.$peran->label(),
            'username' => $username,
            'email' => null,
            'password' => $sandi,
            'wajib_ganti_password' => false,
        ]);
        $user->assignRole($peran->value);

        // Kredensial demo disimpan di storage/app/private (tidak terjangkau browser, diabaikan git).
        $berkas = storage_path('app/private/akun-demo.txt');
        if (app()->runningUnitTests()) {
            return $user;
        }
        if (! is_file($berkas) || $peran === Peran::Sarpras) {
            file_put_contents($berkas, "AKUN DEMO PASSETRA — FIKTIF, hanya untuk pengujian lokal\nDibuat oleh DemoSeeder. Jangan dipakai di server sekolah.\n\n");
        }
        file_put_contents($berkas, "Username: {$username}   Kata sandi: {$sandi}\n", FILE_APPEND);

        $this->command?->warn("Akun demo dibuat: {$username} (FIKTIF). Kata sandi tersimpan di storage/app/private/akun-demo.txt");

        return $user;
    }

    /** @return array<string, mixed> */
    private function buatAkun(): array
    {
        $buat = fn (TipeAkun $tipe, string $nama, ?SaldoNormal $saldo = null) => Akun::factory()
            ->tipe($tipe, $nama)
            ->create($saldo ? ['saldo_normal' => $saldo] : []);

        $bank = collect(range(1, 3))->map(fn ($i) => $buat(TipeAkun::Aset, "Bank Demo {$i}"));

        $asetTetap = collect(range(1, 4))->map(fn ($i) => $buat(TipeAkun::Aset, "Aset Tetap Demo {$i}"));
        // Akumulasi penyusutan: akun kontra-aset dengan saldo normal kredit.
        $akumulasi = collect(range(1, 4))->map(fn ($i) => $buat(TipeAkun::Aset, "Akumulasi Penyusutan Demo {$i}", SaldoNormal::Kredit));

        $bebanPenyusutan = $buat(TipeAkun::Beban, 'Beban Penyusutan Demo');
        $bebanPemeliharaan = $buat(TipeAkun::Beban, 'Beban Pemeliharaan dan Perbaikan Demo');
        $kerugianPenghapusan = $buat(TipeAkun::Beban, 'Kerugian Penghapusan Aset Demo');
        $buat(TipeAkun::Ekuitas, 'Aset Neto Demo');

        return compact('bank', 'asetTetap', 'akumulasi', 'bebanPenyusutan', 'bebanPemeliharaan', 'kerugianPenghapusan');
    }

    /** @param  Collection<int, Akun>  $bank */
    private function buatSumberDana(Collection $bank): Collection
    {
        return $bank->map(fn (Akun $akun, int $i) => SumberDana::factory()->create([
            'nama' => 'Sumber Dana Demo '.($i + 1),
            'akun_bank_id' => $akun->id,
        ]));
    }

    /**
     * Empat kategori: tiga lengkap akunnya, satu SENGAJA tanpa akun beban
     * pemeliharaan untuk menguji pesan kesalahan jurnal perbaikan.
     *
     * @param  array<string, mixed>  $akun
     * @return array{lengkap: Collection<int, KategoriAset>, tanpa_beban_pemeliharaan: KategoriAset, semua: Collection<int, KategoriAset>}
     */
    private function buatKategori(array $akun): array
    {
        $semua = collect(range(0, 3))->map(function (int $i) use ($akun) {
            return KategoriAset::factory()->create([
                'nama' => 'Kategori Demo '.($i + 1),
                'akun_aset_id' => $akun['asetTetap'][$i]->id,
                'akun_akumulasi_id' => $akun['akumulasi'][$i]->id,
                'akun_beban_penyusutan_id' => $akun['bebanPenyusutan']->id,
                'akun_beban_pemeliharaan_id' => $i === 3 ? null : $akun['bebanPemeliharaan']->id,
                'akun_kerugian_penghapusan_id' => $akun['kerugianPenghapusan']->id,
                'keterangan' => $i === 3
                    ? 'FIKTIF: sengaja tanpa akun beban pemeliharaan untuk menguji pesan kesalahan jurnal.'
                    : null,
            ]);
        });

        return [
            'lengkap' => $semua->slice(0, 3)->values(),
            'tanpa_beban_pemeliharaan' => $semua[3],
            'semua' => $semua,
        ];
    }

    /** @return array{siswa: Collection, guru: Collection, tendik: Collection} */
    private function buatPeminjam(): array
    {
        return [
            'siswa' => Peminjam::factory()->siswa()->count(15)->create(),
            'guru' => Peminjam::factory()->guru()->count(6)->create(),
            'tendik' => Peminjam::factory()->tenagaKependidikan()->count(4)->create(),
        ];
    }

    /**
     * Aset lama (dimiliki sebelum sistem dipakai) dengan akumulasi awal.
     *
     * @param  array<string, mixed>  $kategori
     * @return Collection<int, Aset>
     */
    private function buatAsetLama(array $kategori, Collection $ruangan, Collection $sumberDana): Collection
    {
        $hasil = collect();

        foreach ($kategori['semua'] as $kat) {
            $jumlah = $kat->is($kategori['tanpa_beban_pemeliharaan']) ? 4 : 7;

            for ($i = 0; $i < $jumlah; $i++) {
                $aset = Aset::factory()->denganAkumulasiOtomatis()->make([
                    'kategori_aset_id' => $kat->id,
                    'ruangan_id' => $ruangan->random()->id,
                    'sumber_dana_id' => $sumberDana->random()->id,
                    'umur_ekonomis_bulan' => $kat->umur_ekonomis_bulan,
                    'dibuat_oleh' => $this->sarpras->id,
                ]);
                $aset->kode = $this->penomoran->berikutnya('aset', $aset->tanggal_perolehan, ['KATEGORI' => $kat->kode]);
                $aset->save();

                $hasil->push($aset);
            }
        }

        return $hasil;
    }

    /** @param  Collection<int, KategoriAset>  $kategori */
    private function buatPengadaan(Collection $kategori, Collection $ruangan, Collection $sumberDana): void
    {
        $skenario = [
            StatusPengadaan::Draf,
            StatusPengadaan::Diajukan,
            StatusPengadaan::Diajukan,
            StatusPengadaan::Disetujui,
            StatusPengadaan::Ditolak,
            StatusPengadaan::BarangDiterima,
        ];

        foreach ($skenario as $urut => $status) {
            $tanggal = Carbon::today()->subDays(30 - ($urut * 4));
            $dana = $sumberDana->random();

            $pengadaan = new Pengadaan([
                'nomor' => $this->penomoran->berikutnya('pengadaan', $tanggal),
                'tanggal' => $tanggal->toDateString(),
                'unit_pemohon' => fake()->randomElement(['Unit Demo Kurikulum', 'Unit Demo Kesiswaan', 'Unit Demo Tata Usaha']),
                'keperluan' => 'Keperluan demo: '.fake()->sentence(6),
                'sumber_dana_id' => $dana->id,
                'nama_penyedia' => 'Penyedia Demo '.fake()->randomLetter(),
                'dibuat_oleh' => $this->sarpras->id,
            ]);
            $pengadaan->forceFill(['status' => StatusPengadaan::Draf, 'total' => 0]);
            $pengadaan->save();

            $total = 0.0;
            foreach (range(1, fake()->numberBetween(1, 3)) as $baris) {
                $kat = $kategori->random();
                $detail = PengadaanDetail::create([
                    'pengadaan_id' => $pengadaan->id,
                    'kategori_aset_id' => $kat->id,
                    'ruangan_id' => $ruangan->random()->id,
                    'nama_barang' => 'Barang Pengadaan Demo '.fake()->unique()->numberBetween(1, 9999),
                    'merek' => 'Merek Demo',
                    'spesifikasi' => null,
                    'jumlah' => fake()->numberBetween(1, 3),
                    'harga_satuan' => fake()->numberBetween(5, 60) * 100000,
                    'umur_ekonomis_bulan' => null,
                    'nilai_residu_satuan' => 0,
                    'urutan' => $baris,
                ]);
                $total += (float) $detail->subtotal;
            }

            $pengadaan->total = round($total, 2);
            $pengadaan->save();

            $this->majukanPengadaan($pengadaan, $status, $tanggal);
        }
    }

    /** Menjalankan pengadaan melalui state machine sampai status tujuan. */
    private function majukanPengadaan(Pengadaan $pengadaan, StatusPengadaan $tujuan, Carbon $tanggal): void
    {
        if ($tujuan === StatusPengadaan::Draf) {
            return;
        }

        $pengadaan->transisiKe(StatusPengadaan::Diajukan, ['diajukan_at' => $tanggal->copy()->addDay()]);

        if ($tujuan === StatusPengadaan::Diajukan) {
            return;
        }

        if ($tujuan === StatusPengadaan::Ditolak) {
            $pengadaan->transisiKe(StatusPengadaan::Ditolak, [
                'ditolak_at' => $tanggal->copy()->addDays(2),
                'ditolak_oleh' => $this->kepalaSekolah->id,
                'alasan_penolakan' => 'Alasan penolakan demo.',
            ]);

            return;
        }

        $pengadaan->transisiKe(StatusPengadaan::Disetujui, [
            'disetujui_at' => $tanggal->copy()->addDays(2),
            'disetujui_oleh' => $this->kepalaSekolah->id,
        ]);

        if ($tujuan === StatusPengadaan::Disetujui) {
            return;
        }

        $tanggalTerima = $tanggal->copy()->addDays(5);
        $pengadaan->transisiKe(StatusPengadaan::BarangDiterima, [
            'tanggal_diterima' => $tanggalTerima->toDateString(),
            'diterima_oleh' => $this->sarpras->id,
        ]);

        // Setiap unit pada baris barang menjadi satu aset baru.
        foreach ($pengadaan->detail()->with('kategori')->get() as $detail) {
            for ($i = 0; $i < $detail->jumlah; $i++) {
                $aset = new Aset([
                    'kode' => $this->penomoran->berikutnya('aset', $tanggalTerima, ['KATEGORI' => $detail->kategori->kode]),
                    'nama' => $detail->nama_barang,
                    'kategori_aset_id' => $detail->kategori_aset_id,
                    'ruangan_id' => $detail->ruangan_id,
                    'sumber_dana_id' => $pengadaan->sumber_dana_id,
                    'pengadaan_detail_id' => $detail->id,
                    'asal' => AsalAset::Pengadaan,
                    'merek' => $detail->merek,
                    'spesifikasi' => $detail->spesifikasi,
                    'tanggal_perolehan' => $tanggalTerima->toDateString(),
                    'nilai_perolehan' => $detail->harga_satuan,
                    'nilai_residu' => $detail->nilai_residu_satuan,
                    'umur_ekonomis_bulan' => $detail->umurEkonomisEfektif() ?? 48,
                    'akumulasi_penyusutan_awal' => 0,
                    'kondisi' => KondisiAset::Baik,
                    'dibuat_oleh' => $this->sarpras->id,
                ]);
                $aset->save();
            }
        }
    }

    /**
     * Peminjaman lintas status dan lintas jenis peminjam.
     *
     * @param  Collection<int, Aset>  $aset  14 aset berbeda (tidak dipakai transaksi lain)
     * @param  array{siswa: Collection, guru: Collection, tendik: Collection}  $peminjam
     */
    private function buatPeminjaman(Collection $aset, array $peminjam): void
    {
        $hariIni = Carbon::today();
        $ambil = function (int $jumlah) use (&$aset): Collection {
            $bagian = $aset->splice(0, $jumlah);

            return $bagian;
        };

        $skenario = [
            // [status, peminjam, mulai (hari dari sekarang), lama (hari), jumlah aset, keterangan]
            [StatusPeminjaman::Diajukan, $peminjam['guru']->random(), 2, 3, 2],
            [StatusPeminjaman::Dipinjam, $peminjam['guru']->random(), -2, 6, 2],
            // Siswa, sudah lewat jatuh tempo → tampil "Terlambat".
            [StatusPeminjaman::Dipinjam, $peminjam['siswa']->random(), -10, 7, 2, 'siswa_dengan_pj'],
            [StatusPeminjaman::Dipinjam, $peminjam['tendik']->random(), -6, 3, 1],
            [StatusPeminjaman::SudahDikembalikan, $peminjam['siswa']->random(), -30, 3, 2],
            [StatusPeminjaman::SudahDikembalikan, $peminjam['guru']->random(), -20, 5, 2],
            [StatusPeminjaman::Ditolak, $peminjam['siswa']->random(), 3, 2, 2],
        ];

        foreach ($skenario as $baris) {
            [$status, $orang, $mulai, $lama, $jumlah] = $baris;
            $catatan = $baris[5] ?? null;

            $tanggalPinjam = $hariIni->copy()->addDays($mulai);
            $jatuhTempo = $tanggalPinjam->copy()->addDays($lama);
            $tanggalPengajuan = $tanggalPinjam->copy()->subDays(2);

            $peminjaman = new Peminjaman([
                'nomor' => $this->penomoran->berikutnya('peminjaman', $tanggalPengajuan),
                'tanggal_pengajuan' => $tanggalPengajuan->toDateString(),
                'peminjam_id' => $orang->id,
                'penanggung_jawab_id' => $catatan === 'siswa_dengan_pj' ? $peminjam['guru']->random()->id : null,
                'keperluan' => 'Keperluan demo: '.fake()->sentence(5),
                'tanggal_pinjam' => $tanggalPinjam->toDateString(),
                'tanggal_jatuh_tempo' => $jatuhTempo->toDateString(),
                'dibuat_oleh' => $this->sarpras->id,
            ]);
            $peminjaman->save();

            $asetDipinjam = $ambil($jumlah);
            foreach ($asetDipinjam as $item) {
                $peminjaman->detail()->create([
                    'aset_id' => $item->id,
                    'kondisi_saat_pinjam' => $item->kondisi,
                ]);
            }

            $this->majukanPeminjaman($peminjaman, $status, $asetDipinjam, $tanggalPinjam, $jatuhTempo);
        }
    }

    /** @param  Collection<int, Aset>  $aset */
    private function majukanPeminjaman(Peminjaman $peminjaman, StatusPeminjaman $tujuan, Collection $aset, Carbon $tanggalPinjam, Carbon $jatuhTempo): void
    {
        if ($tujuan === StatusPeminjaman::Diajukan) {
            return;
        }

        if ($tujuan === StatusPeminjaman::Ditolak) {
            $peminjaman->transisiKe(StatusPeminjaman::Ditolak, [
                'ditolak_at' => $tanggalPinjam->copy()->subDay(),
                'ditolak_oleh' => $this->sarpras->id,
                'alasan_penolakan' => 'Alasan penolakan demo.',
            ]);

            return;
        }

        $peminjaman->transisiKe(StatusPeminjaman::Dipinjam, [
            'diserahkan_at' => $tanggalPinjam->copy()->setTime(8, 0),
            'diserahkan_oleh' => $this->sarpras->id,
        ]);
        $aset->each(fn (Aset $a) => $a->transisiKe(StatusAset::Dipinjam));

        if ($tujuan === StatusPeminjaman::Dipinjam) {
            return;
        }

        $peminjaman->transisiKe(StatusPeminjaman::SudahDikembalikan, [
            'dikembalikan_at' => $jatuhTempo->copy()->setTime(14, 0),
            'diterima_kembali_oleh' => $this->sarpras->id,
            'catatan_pengembalian' => 'Dikembalikan lengkap (demo).',
        ]);
        $aset->each(fn (Aset $a) => $a->transisiKe(StatusAset::Tersedia));
        $peminjaman->detail()->update(['kondisi_saat_kembali' => KondisiAset::Baik->value]);
    }

    /**
     * @param  Collection<int, Aset>  $aset  4 aset berbeda
     */
    private function buatPerbaikanDanPenghapusan(Collection $aset, KategoriAset $kategoriTanpaBeban): void
    {
        $hariIni = Carbon::today();

        // 1) Dilaporkan — aset masih dapat dipakai sampai dikirim ke teknisi.
        $this->buatPerbaikan($aset[0], $hariIni->copy()->subDays(1));

        // 2) Dikirim ke teknisi — aset dari kategori TANPA akun beban pemeliharaan.
        //    Menyelesaikannya dengan biaya > 0 di Tahap 2 harus menampilkan pesan
        //    kesalahan jurnal "akun beban pemeliharaan dan perbaikan belum diatur".
        $asetUji = Aset::query()
            ->where('kategori_aset_id', $kategoriTanpaBeban->id)
            ->tersedia()
            ->whereDoesntHave('peminjamanDetail')
            ->whereNotIn('id', [$aset[0]->id, $aset[2]->id])
            ->first() ?? $aset[1];
        $uji = $this->buatPerbaikan($asetUji, $hariIni->copy()->subDays(6));
        $this->kirimKeTeknisi($uji, $hariIni->copy()->subDays(5));

        // 3) Tidak dapat diperbaiki (tanpa biaya) → aset rusak berat → diusulkan dihapus.
        $rusak = $aset[2];
        $gagal = $this->buatPerbaikan($rusak, $hariIni->copy()->subDays(20));
        $this->kirimKeTeknisi($gagal, $hariIni->copy()->subDays(19));
        $gagal->transisiKe(StatusPerbaikan::TidakDapatDiperbaiki, [
            'tanggal_selesai' => $hariIni->copy()->subDays(12)->toDateString(),
            'biaya' => 0,
            'hasil' => 'Kerusakan tidak dapat diperbaiki (demo).',
            'kondisi_setelah' => KondisiAset::RusakBerat,
            'diselesaikan_oleh' => $this->sarpras->id,
        ]);
        $rusak->refresh();
        $rusak->kondisi = KondisiAset::RusakBerat;
        $rusak->save();
        $rusak->transisiKe(StatusAset::RusakBerat);

        $penghapusan = new Penghapusan([
            'nomor' => $this->penomoran->berikutnya('penghapusan', $hariIni->copy()->subDays(10)),
            'aset_id' => $rusak->id,
            'rekomendasi_penghapusan_id' => null,
            'tanggal_usul' => $hariIni->copy()->subDays(10)->toDateString(),
            'alasan' => 'Alasan demo: aset rusak berat dan tidak dapat diperbaiki.',
            'diusulkan_oleh' => $this->sarpras->id,
        ]);
        $penghapusan->forceFill(['status' => StatusPenghapusan::Diusulkan]);
        $penghapusan->save();
    }

    private function buatPerbaikan(Aset $aset, Carbon $tanggal): Perbaikan
    {
        $perbaikan = new Perbaikan([
            'nomor' => $this->penomoran->berikutnya('perbaikan', $tanggal),
            'aset_id' => $aset->id,
            'tanggal_lapor' => $tanggal->toDateString(),
            'pelapor' => 'Pelapor Demo',
            'keluhan' => 'Keluhan demo: '.fake()->sentence(6),
            'dibuat_oleh' => $this->sarpras->id,
        ]);
        $perbaikan->save();

        return $perbaikan;
    }

    private function kirimKeTeknisi(Perbaikan $perbaikan, Carbon $tanggal): void
    {
        $aset = $perbaikan->aset()->firstOrFail();

        $perbaikan->transisiKe(StatusPerbaikan::DikirimKeTeknisi, [
            'nama_teknisi' => 'Bengkel Demo '.fake()->randomLetter(),
            'tanggal_kirim' => $tanggal->toDateString(),
            'status_aset_sebelum' => $aset->status,
        ]);

        $aset->transisiKe(StatusAset::Perbaikan);
    }
}
