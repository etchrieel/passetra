<?php

namespace Database\Factories;

use App\Models\SumberDana;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * DATA FIKTIF — saldo acak, bukan saldo sekolah.
 *
 * @extends Factory<SumberDana>
 */
class SumberDanaFactory extends Factory
{
    protected $model = SumberDana::class;

    public function definition(): array
    {
        return [
            'kode' => fake()->unique()->bothify('SD-??##'),
            'nama' => 'Sumber Dana Demo '.fake()->unique()->word(),
            'akun_bank_id' => null,
            'saldo' => fake()->numberBetween(200, 2000) * 100000,
            'keterangan' => null,
            'aktif' => true,
        ];
    }
}
