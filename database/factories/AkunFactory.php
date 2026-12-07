<?php

namespace Database\Factories;

use App\Enums\TipeAkun;
use App\Models\Akun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * DATA FIKTIF — kode dan nama akun acak, bukan COA sekolah.
 *
 * @extends Factory<Akun>
 */
class AkunFactory extends Factory
{
    protected $model = Akun::class;

    public function definition(): array
    {
        $tipe = fake()->randomElement(TipeAkun::cases());

        return [
            'kode' => fake()->unique()->numerify('9-####'),
            'nama' => 'Akun Demo '.fake()->unique()->words(2, true),
            'tipe' => $tipe,
            'saldo_normal' => $tipe->saldoNormal(),
            'keterangan' => null,
            'aktif' => true,
        ];
    }

    public function tipe(TipeAkun $tipe, ?string $nama = null): static
    {
        return $this->state(fn () => [
            'tipe' => $tipe,
            'saldo_normal' => $tipe->saldoNormal(),
            'nama' => $nama ?? 'Akun Demo '.fake()->unique()->words(2, true),
        ]);
    }
}
