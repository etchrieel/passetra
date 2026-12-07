<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pencacah nomor urut. Baris dikunci dengan lockForUpdate() saat
     * mengambil nomor agar dua transaksi bersamaan tidak mendapat nomor sama.
     * kunci = periode reset (mis. "2026", "2026-11", "-") dan, untuk kode aset
     * per kategori, digabung dengan kode kategori (mis. "ELK|2026").
     */
    public function up(): void
    {
        Schema::create('penomoran', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 30);
            $table->string('kunci', 60);
            $table->unsignedInteger('nomor_terakhir')->default(0);
            $table->timestamps();

            $table->unique(['jenis', 'kunci']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penomoran');
    }
};
