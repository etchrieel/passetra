<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penghapusan aset: diusulkan Sarpras (dibantu rekomendasi), diputuskan
     * Kepala Sekolah. Jurnal dibentuk otomatis setelah disetujui.
     * Nilai perolehan/akumulasi/nilai buku disalin saat disetujui sebagai dasar jurnal.
     */
    public function up(): void
    {
        Schema::create('penghapusan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->foreignId('aset_id')->constrained('aset')->restrictOnDelete();
            $table->foreignId('rekomendasi_penghapusan_id')->nullable()
                ->constrained('rekomendasi_penghapusan')->nullOnDelete();
            $table->date('tanggal_usul');
            $table->text('alasan');
            $table->string('status', 20)->index();        // App\Enums\StatusPenghapusan

            $table->date('tanggal_penghapusan')->nullable();
            $table->decimal('nilai_perolehan', 15, 2)->nullable();
            $table->decimal('akumulasi_penyusutan', 15, 2)->nullable();
            $table->decimal('nilai_buku', 15, 2)->nullable();

            $table->foreignId('diusulkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disetujui_at')->nullable();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditolak_at')->nullable();
            $table->foreignId('ditolak_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan_keputusan')->nullable();
            $table->timestamps();

            $table->index(['aset_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penghapusan');
    }
};
