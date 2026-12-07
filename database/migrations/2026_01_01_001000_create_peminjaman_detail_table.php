<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Baris aset pada satu peminjaman. Larangan aset dipinjam di dua peminjaman
     * aktif yang bertumpuk tanggalnya divalidasi di Form Request dan service
     * (tidak dapat dinyatakan sebagai unique index).
     */
    public function up(): void
    {
        Schema::create('peminjaman_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peminjaman_id')->constrained('peminjaman')->cascadeOnDelete();
            $table->foreignId('aset_id')->constrained('aset')->restrictOnDelete();
            $table->string('kondisi_saat_pinjam', 20)->nullable();   // App\Enums\KondisiAset
            $table->string('kondisi_saat_kembali', 20)->nullable();  // App\Enums\KondisiAset
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['peminjaman_id', 'aset_id']);
            $table->index('aset_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjaman_detail');
    }
};
