<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kategori aset beserta pemetaan akun untuk jurnal otomatis.
     * Semua akun boleh kosong agar sistem bisa dimulai dari nol.
     */
    public function up(): void
    {
        Schema::create('kategori_aset', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 150);
            // Umur ekonomis default dalam BULAN (penyusutan dihitung bulanan).
            $table->unsignedSmallInteger('umur_ekonomis_bulan')->nullable();
            // DITETAPKAN SEKOLAH: kategori yang tidak disusutkan (mis. tanah) ditandai false.
            $table->boolean('disusutkan')->default(true);

            $table->foreignId('akun_aset_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->foreignId('akun_akumulasi_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->foreignId('akun_beban_penyusutan_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->foreignId('akun_beban_pemeliharaan_id')->nullable()->constrained('akun')->restrictOnDelete();
            // DITETAPKAN SEKOLAH: selisih nilai buku saat penghapusan dibebankan ke akun ini.
            $table->foreignId('akun_kerugian_penghapusan_id')->nullable()->constrained('akun')->restrictOnDelete();

            $table->text('keterangan')->nullable();
            $table->boolean('aktif')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_aset');
    }
};
