<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Aset tetap. Mendukung aset lama (asal = saldo_awal) yang dimiliki sebelum
     * sistem dipakai melalui akumulasi_penyusutan_awal per tanggal_saldo_awal.
     *
     * Nilai buku = nilai_perolehan − akumulasi_penyusutan_awal − Σ penyusutan.nilai
     */
    public function up(): void
    {
        Schema::create('aset', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->unique();
            $table->string('nama', 150);
            $table->foreignId('kategori_aset_id')->constrained('kategori_aset')->restrictOnDelete();
            $table->foreignId('ruangan_id')->nullable()->constrained('ruangan')->nullOnDelete();
            $table->foreignId('sumber_dana_id')->nullable()->constrained('sumber_dana')->nullOnDelete();
            $table->foreignId('pengadaan_detail_id')->nullable()->constrained('pengadaan_detail')->nullOnDelete();
            $table->string('asal', 20)->default('saldo_awal');   // App\Enums\AsalAset

            $table->string('merek', 100)->nullable();
            $table->text('spesifikasi')->nullable();
            $table->string('nomor_seri', 100)->nullable();

            $table->date('tanggal_perolehan');
            $table->decimal('nilai_perolehan', 15, 2);
            $table->decimal('nilai_residu', 15, 2)->default(0);
            $table->unsignedSmallInteger('umur_ekonomis_bulan');

            // Khusus aset lama: akumulasi penyusutan sebelum sistem dipakai.
            $table->decimal('akumulasi_penyusutan_awal', 15, 2)->default(0);
            // DITETAPKAN SEKOLAH: posisi tanggal akumulasi awal; penyusutan sistem dimulai setelah bulan ini.
            $table->date('tanggal_saldo_awal')->nullable();

            $table->string('kondisi', 20)->default('baik');      // App\Enums\KondisiAset
            $table->string('status', 20)->default('tersedia');   // App\Enums\StatusAset
            $table->string('foto', 255)->nullable();
            $table->text('keterangan')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'kategori_aset_id']);
            $table->index('nama');
            $table->index('tanggal_perolehan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aset');
    }
};
