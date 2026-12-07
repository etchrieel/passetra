<?php

namespace Database\Factories;

use App\Enums\JenisPeminjam;
use App\Models\Peminjam;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * DATA FIKTIF — nama dan nomor induk acak.
 *
 * @extends Factory<Peminjam>
 */
class PeminjamFactory extends Factory
{
    protected $model = Peminjam::class;

    public function definition(): array
    {
        return [
            'jenis' => JenisPeminjam::Guru,
            'nomor_induk' => fake()->unique()->numerify('##########'),
            'nama' => fake()->name(),
            'kelas' => null,
            'jabatan_atau_unit' => 'Guru Mata Pelajaran',
            'no_hp' => fake()->numerify('08##########'),
            'keterangan' => null,
            'aktif' => true,
        ];
    }

    public function siswa(): static
    {
        return $this->state(fn () => [
            'jenis' => JenisPeminjam::Siswa,
            'nomor_induk' => fake()->unique()->numerify('00########'),
            'kelas' => fake()->randomElement(['X', 'XI', 'XII']).' '.fake()->randomElement(['A', 'B', 'C', 'D']),
            'jabatan_atau_unit' => null,
        ]);
    }

    public function guru(): static
    {
        return $this->state(fn () => [
            'jenis' => JenisPeminjam::Guru,
            'kelas' => null,
            'jabatan_atau_unit' => fake()->randomElement(['Guru Mata Pelajaran', 'Wali Kelas', 'Guru BK']),
        ]);
    }

    public function tenagaKependidikan(): static
    {
        return $this->state(fn () => [
            'jenis' => JenisPeminjam::TenagaKependidikan,
            'kelas' => null,
            'jabatan_atau_unit' => fake()->randomElement(['Tata Usaha', 'Perpustakaan', 'Laboratorium']),
        ]);
    }
}
