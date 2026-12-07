<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penyusutan garis lurus per aset per bulan. Unique (aset_id, periode)
     * mencegah satu periode disusutkan dua kali.
     */
    public function up(): void
    {
        Schema::create('penyusutan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aset_id')->constrained('aset')->restrictOnDelete();
            $table->char('periode', 7);                   // format YYYY-MM
            $table->date('tanggal');                      // tanggal akhir bulan periode
            $table->decimal('nilai', 15, 2);
            $table->decimal('akumulasi_sebelum', 15, 2);
            $table->decimal('akumulasi_sesudah', 15, 2);
            $table->decimal('nilai_buku_sesudah', 15, 2);
            $table->foreignId('dijalankan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['aset_id', 'periode']);
            $table->index('periode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penyusutan');
    }
};
