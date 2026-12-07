<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Perbaikan: Dilaporkan → Dikirim ke teknisi → Selesai diperbaiki /
     * Tidak dapat diperbaiki. Biaya > 0 membentuk jurnal
     * (Dr Beban pemeliharaan & perbaikan, Kr Kas/Bank sumber dana).
     */
    public function up(): void
    {
        Schema::create('perbaikan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->foreignId('aset_id')->constrained('aset')->restrictOnDelete();
            $table->date('tanggal_lapor');
            // DITETAPKAN SEKOLAH: pelapor kerusakan dicatat sebagai teks bebas (bukan pengguna sistem).
            $table->string('pelapor', 150)->nullable();
            $table->text('keluhan');
            $table->string('status', 30)->index();        // App\Enums\StatusPerbaikan

            // Nama teknisi/bengkel diisi sebagai teks bebas (tidak ada master Pemasok).
            $table->string('nama_teknisi', 150)->nullable();
            $table->date('tanggal_kirim')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->decimal('biaya', 15, 2)->default(0);
            // DITETAPKAN SEKOLAH: biaya dibayar dari sumber dana yang dipilih; akun kreditnya = akun bank sumber dana.
            $table->foreignId('sumber_dana_id')->nullable()->constrained('sumber_dana')->restrictOnDelete();
            $table->text('hasil')->nullable();
            $table->string('kondisi_setelah', 20)->nullable();   // App\Enums\KondisiAset
            // Status aset sebelum masuk perbaikan, untuk dipulihkan saat selesai.
            $table->string('status_aset_sebelum', 20)->nullable();

            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diselesaikan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['aset_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perbaikan');
    }
};
