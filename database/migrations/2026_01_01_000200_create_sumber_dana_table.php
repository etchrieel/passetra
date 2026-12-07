<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sumber dana beserta akun bank/kas dan saldo (isian manual).
     * akun_bank_id boleh kosong agar sistem dapat dimulai dari nol; jurnal yang
     * membutuhkannya akan ditolak dengan pesan yang jelas sampai akun diatur.
     */
    public function up(): void
    {
        Schema::create('sumber_dana', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 150);
            $table->foreignId('akun_bank_id')->nullable()->constrained('akun')->restrictOnDelete();
            // DITETAPKAN SEKOLAH: saldo diisi dan diubah manual oleh Sarpras (CRUD),
            // tidak dihitung otomatis dari transaksi.
            $table->decimal('saldo', 15, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->boolean('aktif')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sumber_dana');
    }
};
