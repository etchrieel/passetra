<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Baris jurnal. Tiap baris berisi debit ATAU kredit (yang lain 0).
     * Keseimbangan (Σ debit = Σ kredit, minimal 2 baris) dijaga JournalService.
     *
     * DITETAPKAN SEKOLAH: bila akun pada kategori/sumber dana belum diatur,
     * transaksi tetap tersimpan dan jurnalnya disimpan berstatus Draf dengan
     * akun_id kosong pada baris yang bersangkutan. akun_yang_dibutuhkan
     * menjelaskan akun apa yang harus diatur. Jurnal hanya boleh diposting
     * setelah semua baris memiliki akun.
     */
    public function up(): void
    {
        Schema::create('jurnal_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jurnal_id')->constrained('jurnal')->cascadeOnDelete();
            $table->foreignId('akun_id')->nullable()->constrained('akun')->restrictOnDelete();
            // Mis. "akun beban pemeliharaan dan perbaikan — kategori Proyektor".
            $table->string('akun_yang_dibutuhkan', 255)->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->string('keterangan', 255)->nullable();
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('kredit', 15, 2)->default(0);
            $table->timestamps();

            $table->index(['akun_id', 'jurnal_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jurnal_detail');
    }
};
