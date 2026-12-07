<?php

use App\Enums\KelompokPenyusutan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kategori penyusutan aset (Kelompok 1–4, Bangunan permanen/tidak permanen,
 * Tidak disusutkan). Menentukan umur ekonomis aset secara otomatis.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aset', function (Blueprint $table) {
            $table->string('kelompok_penyusutan', 40)->nullable()->after('umur_ekonomis_bulan');
        });

        // Isi data lama dari umur ekonomis yang cocok dengan salah satu kelompok.
        foreach (DB::table('aset')->select('id', 'umur_ekonomis_bulan')->get() as $a) {
            $kelompok = KelompokPenyusutan::dariUmur((int) $a->umur_ekonomis_bulan);
            if ($kelompok) {
                DB::table('aset')->where('id', $a->id)->update(['kelompok_penyusutan' => $kelompok->value]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('aset', function (Blueprint $table) {
            $table->dropColumn('kelompok_penyusutan');
        });
    }
};
