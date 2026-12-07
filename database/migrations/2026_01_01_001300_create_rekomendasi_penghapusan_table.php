<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hasil penilai berbobot (deterministik) untuk satu aset pada satu waktu.
     * rincian menyimpan per faktor: nilai mentah, skor 0–100, bobot, kontribusi,
     * dan kalimat penjelasan. konfigurasi menyimpan salinan bobot & ambang
     * yang dipakai, agar skor lama tetap dapat dijelaskan bila config berubah.
     */
    public function up(): void
    {
        Schema::create('rekomendasi_penghapusan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aset_id')->constrained('aset')->restrictOnDelete();
            $table->decimal('skor', 5, 2);
            $table->string('hasil', 30);                  // App\Enums\HasilRekomendasi
            $table->json('rincian');
            $table->text('alasan');
            $table->json('konfigurasi');
            $table->foreignId('dihitung_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['aset_id', 'created_at']);
            $table->index('skor');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekomendasi_penghapusan');
    }
};
