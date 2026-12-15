<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\KategoriAset;
use App\Models\Pengadaan;
use App\Models\Peminjam;
use App\Models\Ruangan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Tests\Concerns\SiapkanDataUji;
use Tests\TestCase;

/**
 * Validasi formulir: isian wajib, pesan berbahasa Indonesia (tanpa kunci
 * "validation.xxx"), filter akun kategori, format kode akun, dan checkbox.
 */
class ValidasiFormulirTest extends TestCase
{
    use RefreshDatabase, SiapkanDataUji;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataUji();
    }

    /** Pesan galat pertama untuk sebuah isian dari sesi. */
    private function galat(string $isian): string
    {
        return (string) session('errors')?->first($isian);
    }

    // ---------------------------------------------------------------
    // 2. Pesan kesalahan tidak lagi berupa kunci terjemahan
    // ---------------------------------------------------------------

    public function test_semua_aturan_yang_dipakai_punya_terjemahan(): void
    {
        $this->assertSame('id', app()->getLocale());

        $aturan = ['required', 'required_if', 'string', 'integer', 'numeric', 'decimal', 'date', 'date_format',
            'before_or_equal', 'after_or_equal', 'unique', 'exists', 'regex', 'boolean', 'array', 'distinct',
            'in', 'enum', 'file', 'mimes', 'confirmed', 'different', 'current_password', 'between.numeric',
            'between.string', 'min.numeric', 'min.string', 'min.array', 'max.numeric', 'max.string', 'max.array',
            'max.file', 'lte.numeric', 'gt.numeric', 'password.letters', 'password.numbers'];

        foreach ($aturan as $a) {
            $this->assertNotSame("validation.{$a}", __("validation.{$a}"), "Pesan untuk aturan {$a} belum diterjemahkan.");
        }
        $this->assertNotSame('pagination.next', __('pagination.next'));
    }

    public function test_pesan_batas_menyebut_nama_kolom_dan_nilai_batas(): void
    {
        $this->actingAs($this->sarpras)
            ->post(route('master.kategori-aset.store'), [
                'kode' => 'BRU', 'nama' => str_repeat('A', 151), 'disusutkan' => 1, 'umur_ekonomis_tahun' => 0,
            ])
            ->assertSessionHasErrors(['nama', 'umur_ekonomis_tahun']);

        $this->assertStringStartsWith('Nama kategori maksimal 150 karakter.', $this->galat('nama'));
        $this->assertStringStartsWith('Umur ekonomis minimal 1 tahun.', $this->galat('umur_ekonomis_tahun'));
        $this->assertStringNotContainsString('validation.', $this->galat('nama').$this->galat('umur_ekonomis_tahun'));
    }

    public function test_tanggal_hari_ini_ditulis_ramah_pengguna(): void
    {
        $aset = $this->buatAset();
        $this->actingAs($this->sarpras)
            ->post(route('transaksi.penghapusan.store'), [
                'aset_id' => $aset->id, 'tanggal_usul' => now()->addDay()->toDateString(), 'alasan' => 'Rusak total',
            ])
            ->assertSessionHasErrors('tanggal_usul');

        $this->assertStringStartsWith('Tanggal usul tidak boleh melewati tanggal hari ini.', $this->galat('tanggal_usul'));
    }

    public function test_validator_impor_juga_berbahasa_indonesia(): void
    {
        $pesan = Validator::make(['nama' => str_repeat('A', 151)], ['nama' => 'max:150'])->errors()->first('nama');

        $this->assertStringStartsWith('Nama maksimal 150 karakter.', $pesan);
    }

    // ---------------------------------------------------------------
    // 1. Isian wajib
    // ---------------------------------------------------------------

    public function test_isian_wajib_ruangan_memakai_pola_pesan_yang_sama(): void
    {
        $this->actingAs($this->sarpras)
            ->post(route('master.ruangan.store'), ['kode' => 'R-900', 'nama' => 'Lab Uji'])
            ->assertSessionHasErrors(['gedung', 'lantai', 'penanggung_jawab']);

        $this->assertSame('Gedung wajib diisi. Isi gedung terlebih dahulu.', $this->galat('gedung'));
        $this->assertSame('Penanggung jawab wajib diisi. Isi penanggung jawab terlebih dahulu.', $this->galat('penanggung_jawab'));
        $this->assertDatabaseMissing('ruangan', ['kode' => 'R-900']);
    }

    public function test_isian_wajib_peminjam_sesuai_jenis(): void
    {
        $guru = ['jenis' => 'guru', 'nomor_induk' => '1987', 'nama' => 'Guru Uji', 'no_hp' => '0812 3456 7890'];

        $this->actingAs($this->sarpras)->post(route('master.peminjam.store'), $guru)
            ->assertSessionHasErrors('jabatan_atau_unit')->assertSessionDoesntHaveErrors('kelas');
        $this->post(route('master.peminjam.store'), ['jabatan_atau_unit' => 'Guru TIK', 'no_hp' => ''] + $guru)
            ->assertSessionHasErrors('no_hp');
        $this->assertSame('Nomor HP wajib diisi. Isi nomor HP terlebih dahulu.', $this->galat('no_hp'));

        // Siswa: kelas wajib, jabatan tidak.
        $this->post(route('master.peminjam.store'), ['jenis' => 'siswa', 'nomor_induk' => '0012', 'nama' => 'Siswa Uji', 'no_hp' => '0812'])
            ->assertSessionHasErrors('kelas')->assertSessionDoesntHaveErrors('jabatan_atau_unit');

        $this->post(route('master.peminjam.store'), ['jabatan_atau_unit' => 'Guru TIK'] + $guru)->assertSessionHasNoErrors();
        $this->assertSame('Guru TIK', Peminjam::query()->sole()->jabatan_atau_unit);
    }

    public function test_batas_nomor_hp_peminjam(): void
    {
        $data = ['jenis' => 'guru', 'nama' => 'Guru Uji', 'jabatan_atau_unit' => 'Guru TIK'];

        $this->actingAs($this->sarpras)
            ->post(route('master.peminjam.store'), $data + ['nomor_induk' => 'A1', 'no_hp' => '081abcd7980'])
            ->assertSessionHasErrors('no_hp');
        $this->post(route('master.peminjam.store'), $data + ['nomor_induk' => 'A2', 'no_hp' => str_repeat('1', 21)])
            ->assertSessionHasErrors('no_hp');
        $this->assertStringStartsWith('Nomor HP maksimal 20 karakter.', $this->galat('no_hp'));
        $this->post(route('master.peminjam.store'), $data + ['nomor_induk' => 'A3', 'no_hp' => str_repeat('1', 20)])
            ->assertSessionHasNoErrors();
    }

    public function test_aset_lama_wajib_ruangan_sumber_dana_dan_nilai_residu(): void
    {
        $this->actingAs($this->sarpras)
            ->post(route('master.aset.store'), [
                'nama' => 'Meja Uji', 'kategori_aset_id' => $this->kategoriLengkap->id, 'kondisi' => 'baik',
                'tanggal_perolehan' => now()->subYear()->toDateString(), 'nilai_perolehan' => 1000000,
                'kelompok_penyusutan' => 'kelompok_1',
            ])
            ->assertSessionHasErrors(['ruangan_id', 'sumber_dana_id', 'nilai_residu']);
    }

    public function test_umur_ekonomis_baris_pengadaan_wajib_bila_kategori_disusutkan(): void
    {
        $baris = ['kategori_aset_id' => $this->kategoriLengkap->id, 'ruangan_id' => $this->ruangan->id, 'nama_barang' => 'Laptop',
            'jumlah' => 1, 'harga_satuan' => 1000000, 'nilai_residu_satuan' => 0];
        $data = ['tanggal' => now()->toDateString(), 'unit_pemohon' => 'Lab', 'keperluan' => 'Praktik', 'sumber_dana_id' => $this->sumberDana->id];

        $this->actingAs($this->sarpras)->post(route('transaksi.pengadaan.store'), $data + ['baris' => [$baris]])
            ->assertSessionHasErrors('baris.0.umur_ekonomis_tahun');
        $this->post(route('transaksi.pengadaan.store'), $data + ['baris' => [['ruangan_id' => null] + $baris + ['umur_ekonomis_tahun' => 4]]])
            ->assertSessionHasErrors('baris.0.ruangan_id');
        $this->post(route('transaksi.pengadaan.store'), $data + ['baris' => [$baris + ['umur_ekonomis_tahun' => 4]]])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, Pengadaan::query()->count());
        // Umur diisi dalam tahun, disimpan dalam bulan.
        $this->assertSame(48, Pengadaan::query()->sole()->detail()->sole()->umur_ekonomis_bulan);
    }

    // ---------------------------------------------------------------
    // Checkbox boolean
    // ---------------------------------------------------------------

    public function test_menghilangkan_centang_tersimpan_sebagai_false(): void
    {
        $ruangan = Ruangan::factory()->create(['aktif' => true]);
        $data = ['kode' => $ruangan->kode, 'nama' => $ruangan->nama, 'gedung' => 'A', 'lantai' => '1', 'penanggung_jawab' => 'Pak Uji'];

        // Formulir mengirim hidden "0" lalu checkbox tidak terkirim → aktif = "0".
        $this->actingAs($this->sarpras)->put(route('master.ruangan.update', $ruangan), $data + ['aktif' => '0'])
            ->assertSessionHasNoErrors();
        $this->assertFalse($ruangan->refresh()->aktif);

        $this->put(route('master.ruangan.update', $ruangan), $data + ['aktif' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue($ruangan->refresh()->aktif);

        $kategori = KategoriAset::factory()->create(['kode' => 'TNH', 'disusutkan' => true, 'umur_ekonomis_bulan' => 48]);
        $this->put(route('master.kategori-aset.update', $kategori), ['kode' => 'TNH', 'nama' => 'Tanah', 'disusutkan' => '0', 'aktif' => '0'])
            ->assertSessionHasNoErrors();
        $this->assertFalse($kategori->refresh()->disusutkan);
        $this->assertFalse($kategori->aktif);
    }

    public function test_popup_kanan_atas_untuk_gagal_dan_berhasil(): void
    {
        $this->actingAs($this->sarpras)
            ->from(route('master.ruangan.create'))
            ->followingRedirects()
            ->post(route('master.ruangan.store'), ['kode' => 'R-901', 'nama' => 'Lab Uji'])
            ->assertSee('data-popup="gagal"', false)
            ->assertSee('Gagal disimpan.')
            ->assertSee('Ada 3 isian yang belum benar.')
            ->assertSee('Gedung wajib diisi. Isi gedung terlebih dahulu.'); // pesan rinci tetap di bawah isian

        $this->followingRedirects()
            ->post(route('master.ruangan.store'), ['kode' => 'R-901', 'nama' => 'Lab Uji', 'gedung' => 'A', 'lantai' => '1', 'penanggung_jawab' => 'Pak Uji'])
            ->assertSee('data-popup="berhasil"', false)
            ->assertSee('fixed right-4 top-4', false)
            ->assertDontSee('data-popup="gagal"', false);
    }

    public function test_isian_kata_sandi_punya_tombol_lihat(): void
    {
        $this->app['auth']->forgetGuards(); // siapkanDataUji() sudah masuk sebagai Sarpras
        $html = $this->get(route('login'))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'aria-label="Tampilkan password"'));
        $this->assertMatchesRegularExpression('/id="isian-password"\s+name="password"\s+type="password"/', $html);

        $html = $this->actingAs($this->sarpras)->withSession(['_old_input' => ['password_lama' => 'rahasia-uji']])
            ->get('/ganti-kata-sandi')->assertOk()->getContent();
        $this->assertSame(3, substr_count($html, 'aria-label="Tampilkan '));
        $this->assertStringNotContainsString('rahasia-uji', $html);
    }

    public function test_formulir_yang_diubah_menampilkan_tanda_wajib(): void
    {
        $this->actingAs($this->sarpras);
        $wajib = '<span class="text-bahaya" aria-hidden="true">*</span>';

        foreach ([
            'master.aset.create' => ['Ruangan', 'Sumber dana perolehan', 'Nilai residu'],
            'master.peminjam.create' => ['Kelas', 'Jabatan / unit', 'Nomor HP'],
            'master.ruangan.create' => ['Gedung', 'Lantai', 'Penanggung jawab'],
            'transaksi.perbaikan.create' => ['Pelapor'],
            'transaksi.pengadaan.create' => ['Ruangan tujuan', 'Residu per unit (Rp)'],
        ] as $rute => $label) {
            $html = $this->get(route($rute))->assertOk()->getContent();
            foreach ($label as $l) {
                $this->assertMatchesRegularExpression('/'.preg_quote($l, '/').'\s*'.preg_quote($wajib, '/').'/', $html, "{$rute}: {$l}");
            }
        }
    }

    public function test_formulir_checkbox_mengirim_nilai_nol_sebelum_checkbox(): void
    {
        $html = $this->actingAs($this->sarpras)->get(route('master.ruangan.create'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/name="aktif" value="0">.*?name="aktif" type="checkbox" value="1"/s', $html);

        $html = $this->get(route('master.kategori-aset.create'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/name="disusutkan" value="0">.*?type="checkbox" name="disusutkan" value="1"/s', $html);
    }

    // ---------------------------------------------------------------
    // 3. Dropdown akun jurnal otomatis kategori aset
    // ---------------------------------------------------------------

    public function test_akun_kategori_harus_sesuai_jenisnya(): void
    {
        $data = ['kode' => 'ELK', 'nama' => 'Elektronik', 'disusutkan' => 1, 'umur_ekonomis_tahun' => 4];

        $this->actingAs($this->sarpras)->post(route('master.kategori-aset.store'), $data + [
            'akun_aset_id' => $this->akunAkumulasi->id,        // kontra aset, bukan aset tetap
            'akun_akumulasi_id' => $this->akunAset->id,        // saldo normal debit
            'akun_beban_penyusutan_id' => $this->akunAset->id, // bukan beban
            'akun_beban_pemeliharaan_id' => $this->akunBank->id,
            'akun_kerugian_penghapusan_id' => $this->akunAkumulasi->id,
        ])->assertSessionHasErrors([
            'akun_aset_id', 'akun_akumulasi_id', 'akun_beban_penyusutan_id', 'akun_beban_pemeliharaan_id', 'akun_kerugian_penghapusan_id',
        ]);
        $this->assertStringStartsWith('Akun aset tetap harus akun aktif bertipe Aset bersaldo normal Debit.', $this->galat('akun_aset_id'));
        $this->assertStringStartsWith('Akun akumulasi penyusutan harus akun aktif bertipe Aset bersaldo normal Kredit.', $this->galat('akun_akumulasi_id'));

        // Kosong tetap boleh; akun yang sesuai diterima.
        $this->post(route('master.kategori-aset.store'), $data)->assertSessionHasNoErrors();
        $this->post(route('master.kategori-aset.store'), ['kode' => 'FRN'] + $data + [
            'akun_aset_id' => $this->akunAset->id,
            'akun_akumulasi_id' => $this->akunAkumulasi->id,
            'akun_beban_penyusutan_id' => $this->akunBebanPenyusutan->id,
            'akun_beban_pemeliharaan_id' => $this->akunBebanPemeliharaan->id,
            'akun_kerugian_penghapusan_id' => $this->akunKerugian->id,
        ])->assertSessionHasNoErrors();
    }

    public function test_dropdown_akun_kategori_hanya_menampilkan_jenis_yang_sesuai(): void
    {
        $html = $this->actingAs($this->sarpras)->get(route('master.kategori-aset.create'))->assertOk()->getContent();

        $opsi = function (string $kolom) use ($html): string {
            preg_match('/<select id="isian-'.$kolom.'".*?<\/select>/s', $html, $m);

            return $m[0] ?? '';
        };

        $this->assertStringContainsString($this->akunAset->label, $opsi('akun_aset_id'));
        $this->assertStringNotContainsString($this->akunAkumulasi->label, $opsi('akun_aset_id'));
        $this->assertStringNotContainsString($this->akunBebanPenyusutan->label, $opsi('akun_aset_id'));

        $this->assertStringContainsString($this->akunAkumulasi->label, $opsi('akun_akumulasi_id'));
        $this->assertStringNotContainsString($this->akunAset->label, $opsi('akun_akumulasi_id'));

        foreach (['akun_beban_penyusutan_id', 'akun_beban_pemeliharaan_id', 'akun_kerugian_penghapusan_id'] as $kolom) {
            $this->assertStringContainsString($this->akunBebanPenyusutan->label, $opsi($kolom));
            $this->assertStringNotContainsString($this->akunAset->label, $opsi($kolom));
            $this->assertStringNotContainsString($this->akunAkumulasi->label, $opsi($kolom));
        }
    }

    // ---------------------------------------------------------------
    // 4. Format kode akun COA
    // ---------------------------------------------------------------

    public function test_format_kode_akun(): void
    {
        $data = ['nama' => 'Kas Uji', 'tipe' => 'aset', 'saldo_normal' => 'debit'];
        $this->actingAs($this->sarpras);

        $this->post(route('master.akun.store'), $data + ['kode' => ''])->assertSessionHasErrors('kode');
        $this->assertSame('Kode akun wajib diisi. Isi kode akun terlebih dahulu.', $this->galat('kode'));

        foreach (['1 1300', '1-13a0', 'abc', '-1300', '1300-', '1--1300', '1.1300', '1-1300#'] as $salah) {
            $this->post(route('master.akun.store'), $data + ['kode' => $salah])->assertSessionHasErrors('kode');
            $this->assertStringStartsWith('Kode akun hanya boleh berisi angka yang dipisah tanda hubung', $this->galat('kode'), "Kode {$salah}");
        }

        $this->post(route('master.akun.store'), $data + ['kode' => Str::repeat('1', 31)])->assertSessionHasErrors('kode');
        $this->assertStringStartsWith('Kode akun maksimal 30 karakter.', $this->galat('kode'));

        $this->post(route('master.akun.store'), $data + ['kode' => Str::repeat('1', 30)])->assertSessionHasNoErrors();
        $this->post(route('master.akun.store'), $data + ['kode' => '1-1300'])->assertSessionHasNoErrors();
        $this->post(route('master.akun.store'), $data + ['kode' => '1'])->assertSessionHasNoErrors();

        $this->post(route('master.akun.store'), $data + ['kode' => '1-1300'])->assertSessionHasErrors('kode');
        $this->assertStringContainsString('sudah dipakai akun lain', $this->galat('kode'));
        $this->assertSame(1, Akun::query()->where('kode', '1-1300')->count());
    }
}
