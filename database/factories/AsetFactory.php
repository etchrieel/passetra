<?php

namespace Database\Factories;

use App\Enums\AsalAset;
use App\Enums\KondisiAset;
use App\Enums\StatusAset;
use App\Models\Aset;
use App\Models\KategoriAset;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * DATA FIKTIF — aset lama (saldo awal) dengan nilai acak.
 * Kode default acak; DemoSeeder mengganti dengan kode dari PenomoranService.
 *
 * @extends Factory<Aset>
 */
class AsetFactory extends Factory
{
    protected $model = Aset::class;

    public function definition(): array
    {
        $nilaiPerolehan = fake()->numberBetween(10, 400) * 50000;
        $umur = fake()->randomElement([48, 60, 96]);
        $tanggalPerolehan = fake()->dateTimeBetween('-5 years', '-6 months');

        return [
            'kode' => fake()->unique()->bothify('DEMO-#####'),
            'nama' => 'Barang Demo '.fake()->unique()->numberBetween(1, 99999),
            'kategori_aset_id' => KategoriAset::factory(),
            'ruangan_id' => null,
            'sumber_dana_id' => null,
            'pengadaan_detail_id' => null,
            'asal' => AsalAset::SaldoAwal,
            'merek' => fake()->randomElement(['Merek A', 'Merek B', 'Merek C', null]),
            'spesifikasi' => null,
            'nomor_seri' => fake()->optional()->bothify('SN-########'),
            'tanggal_perolehan' => $tanggalPerolehan->format('Y-m-d'),
            'nilai_perolehan' => $nilaiPerolehan,
            'nilai_residu' => 0,
            'umur_ekonomis_bulan' => $umur,
            'akumulasi_penyusutan_awal' => 0,
            // Posisi saldo awal 4 bulan lalu agar DemoSeeder dapat menyusutkan 3 bulan terakhir.
            'tanggal_saldo_awal' => now()->startOfMonth()->subMonths(4)->endOfMonth()->toDateString(),
            'kondisi' => fake()->randomElement([KondisiAset::Baik, KondisiAset::Baik, KondisiAset::RusakRingan]),
            'status' => StatusAset::Tersedia,
            'keterangan' => null,
        ];
    }

    /**
     * Isi akumulasi penyusutan awal secara konsisten dengan umur aset sampai
     * tanggal saldo awal (garis lurus), tidak melebihi nilai yang dapat disusutkan.
     * Hanya dipakai bila diminta (DemoSeeder), agar nilai eksplisit di tes tidak tertimpa.
     */
    public function denganAkumulasiOtomatis(): static
    {
        return $this->afterMaking(function (Aset $aset) {
            if ($aset->asal !== AsalAset::SaldoAwal || ! $aset->tanggal_saldo_awal) {
                return;
            }

            $bulan = (int) $aset->tanggal_perolehan->copy()->startOfMonth()
                ->diffInMonths($aset->tanggal_saldo_awal->copy()->startOfMonth());
            $bulan = max(0, min($bulan, (int) $aset->umur_ekonomis_bulan));

            $aset->akumulasi_penyusutan_awal = min(
                round($aset->penyusutanPerBulan() * $bulan, 2),
                $aset->nilaiTersusutkan()
            );
        });
    }
}
