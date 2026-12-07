<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bagan akun (COA). Diisi sendiri oleh Sarpras; tidak ada kode akun yang
     * ditanam di migration maupun DatabaseSeeder.
     */
    public function up(): void
    {
        Schema::create('akun', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 150);
            $table->string('tipe', 20)->index();          // App\Enums\TipeAkun
            $table->string('saldo_normal', 10);           // App\Enums\SaldoNormal
            $table->text('keterangan')->nullable();
            $table->boolean('aktif')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('akun');
    }
};
