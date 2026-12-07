<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master peminjam: Siswa, Guru, Tenaga Kependidikan. Peminjam BUKAN
     * pengguna sistem; Sarpras mencatat peminjaman atas nama mereka.
     */
    public function up(): void
    {
        Schema::create('peminjam', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 30);                  // App\Enums\JenisPeminjam
            // NIS/NISN untuk siswa, NIP/NIY untuk guru dan tenaga kependidikan.
            $table->string('nomor_induk', 30);
            $table->string('nama', 150);
            $table->string('kelas', 20)->nullable();      // wajib untuk siswa
            $table->string('jabatan_atau_unit', 150)->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->text('keterangan')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['jenis', 'nomor_induk']);
            $table->index(['jenis', 'aktif']);
            $table->index('nama');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjam');
    }
};
