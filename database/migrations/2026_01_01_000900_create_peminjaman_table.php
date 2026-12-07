<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Peminjaman: Diajukan → Disetujui → Dipinjam → Sudah dikembalikan
     * (atau Ditolak). "Terlambat" dihitung, tidak disimpan.
     * Pengembalian adalah perubahan status, bukan transaksi terpisah.
     */
    public function up(): void
    {
        Schema::create('peminjaman', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->date('tanggal_pengajuan');
            $table->foreignId('peminjam_id')->constrained('peminjam')->restrictOnDelete();
            // DITETAPKAN SEKOLAH: penanggung jawab (guru) untuk siswa tidak wajib.
            $table->foreignId('penanggung_jawab_id')->nullable()->constrained('peminjam')->nullOnDelete();
            $table->text('keperluan');
            $table->date('tanggal_pinjam');
            $table->date('tanggal_jatuh_tempo');
            $table->string('status', 30);                 // App\Enums\StatusPeminjaman

            $table->timestamp('disetujui_at')->nullable();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditolak_at')->nullable();
            $table->foreignId('ditolak_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->text('alasan_penolakan')->nullable();
            $table->timestamp('diserahkan_at')->nullable();
            $table->foreignId('diserahkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dikembalikan_at')->nullable();
            $table->foreignId('diterima_kembali_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan_pengembalian')->nullable();

            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'tanggal_jatuh_tempo']);
            $table->index(['tanggal_pinjam', 'tanggal_jatuh_tempo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjaman');
    }
};
