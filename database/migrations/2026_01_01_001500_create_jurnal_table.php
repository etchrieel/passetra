<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Header jurnal umum. Setiap jurnal otomatis menyimpan referensi polimorfik
     * ke transaksi sumbernya; unique (sumber_type, sumber_id, jenis) menjamin
     * satu jurnal per transaksi sumber per jenis (proses ulang idempotent).
     */
    public function up(): void
    {
        Schema::create('jurnal', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->date('tanggal');
            $table->string('jenis', 20);                  // App\Enums\JenisJurnal
            $table->string('sumber_type', 100);
            $table->unsignedBigInteger('sumber_id');
            // Nomor transaksi sumber disalin agar tetap terbaca di laporan.
            $table->string('nomor_sumber', 50)->nullable();
            $table->string('keterangan', 255);
            $table->decimal('total_debit', 15, 2);
            $table->decimal('total_kredit', 15, 2);
            $table->string('status', 20)->index();        // App\Enums\StatusJurnal
            $table->timestamp('diposting_at')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['sumber_type', 'sumber_id', 'jenis'], 'jurnal_sumber_jenis_unique');
            $table->index('tanggal');
            $table->index(['jenis', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jurnal');
    }
};
