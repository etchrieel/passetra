<?php

namespace Database\Factories;

use App\Models\KategoriAset;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * DATA FIKTIF. Akun dibiarkan kosong secara default; DemoSeeder mengisinya.
 *
 * @extends Factory<KategoriAset>
 */
class KategoriAsetFactory extends Factory
{
    protected $model = KategoriAset::class;

    public function definition(): array
    {
        return [
            'kode' => strtoupper(fake()->unique()->lexify('???')),
            'nama' => 'Kategori Demo '.fake()->unique()->word(),
            'umur_ekonomis_bulan' => fake()->randomElement([48, 60, 96, 120]),
            'disusutkan' => true,
            'akun_aset_id' => null,
            'akun_akumulasi_id' => null,
            'akun_beban_penyusutan_id' => null,
            'akun_beban_pemeliharaan_id' => null,
            'akun_kerugian_penghapusan_id' => null,
            'keterangan' => null,
            'aktif' => true,
        ];
    }
}
