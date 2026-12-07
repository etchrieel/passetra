<?php

namespace Database\Factories;

use App\Models\Ruangan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * DATA FIKTIF.
 *
 * @extends Factory<Ruangan>
 */
class RuanganFactory extends Factory
{
    protected $model = Ruangan::class;

    public function definition(): array
    {
        return [
            'kode' => fake()->unique()->bothify('R-###'),
            'nama' => 'Ruang Demo '.fake()->unique()->numberBetween(1, 999),
            'gedung' => 'Gedung '.fake()->randomElement(['A', 'B', 'C']),
            'lantai' => (string) fake()->numberBetween(1, 3),
            'penanggung_jawab' => fake()->name(),
            'keterangan' => null,
            'aktif' => true,
        ];
    }
}
