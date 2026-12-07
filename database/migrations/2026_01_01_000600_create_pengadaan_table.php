<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pengadaan: Draf → Diajukan → Disetujui → Barang diterima → Sudah dibayar
     * (atau Ditolak). Jurnal dibentuk saat Sudah dibayar.
     */
    public function up(): void
    {
        Schema::create('pengadaan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->date('tanggal');
            // DITETAPKAN SEKOLAH: pemohon pengadaan adalah unit kerja (teks), bukan peminjam.
            $table->string('unit_pemohon', 150);
            $table->text('keperluan');
            $table->foreignId('sumber_dana_id')->constrained('sumber_dana')->restrictOnDelete();
            // DITETAPKAN SEKOLAH: nama penyedia dicatat sebagai teks bebas (tidak ada master Pemasok).
            $table->string('nama_penyedia', 150)->nullable();
            $table->decimal('total', 15, 2)->default(0);
            $table->string('status', 30)->index();        // App\Enums\StatusPengadaan

            $table->timestamp('diajukan_at')->nullable();
            $table->timestamp('disetujui_at')->nullable();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditolak_at')->nullable();
            $table->foreignId('ditolak_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->text('alasan_penolakan')->nullable();
            $table->date('tanggal_diterima')->nullable();
            $table->foreignId('diterima_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->date('tanggal_dibayar')->nullable();
            $table->foreignId('dibayar_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nomor_bukti_bayar', 100)->nullable();

            $table->text('catatan')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengadaan');
    }
};
