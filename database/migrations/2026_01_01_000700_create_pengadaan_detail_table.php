<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Baris barang pengadaan. Saat barang diterima, setiap unit pada baris ini
     * menjadi satu aset baru (aset.pengadaan_detail_id).
     */
    public function up(): void
    {
        Schema::create('pengadaan_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengadaan_id')->constrained('pengadaan')->cascadeOnDelete();
            $table->foreignId('kategori_aset_id')->constrained('kategori_aset')->restrictOnDelete();
            $table->foreignId('ruangan_id')->nullable()->constrained('ruangan')->nullOnDelete();
            $table->string('nama_barang', 150);
            $table->string('merek', 100)->nullable();
            $table->text('spesifikasi')->nullable();
            $table->unsignedInteger('jumlah');
            $table->decimal('harga_satuan', 15, 2);
            $table->decimal('subtotal', 15, 2);
            // Bila kosong, memakai umur ekonomis default kategori.
            $table->unsignedSmallInteger('umur_ekonomis_bulan')->nullable();
            $table->decimal('nilai_residu_satuan', 15, 2)->default(0);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengadaan_detail');
    }
};
