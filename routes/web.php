<?php

use App\Http\Controllers\Auth\GantiPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CariController;
use App\Http\Controllers\DasborController;
use App\Http\Controllers\JurnalController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LogAktivitasController;
use App\Http\Controllers\Master\AkunController;
use App\Http\Controllers\Master\AsetController;
use App\Http\Controllers\Master\ImporController;
use App\Http\Controllers\Master\KategoriAsetController;
use App\Http\Controllers\Master\PeminjamController;
use App\Http\Controllers\Master\RuanganController;
use App\Http\Controllers\Master\SumberDanaController;
use App\Http\Controllers\Transaksi\PeminjamanController;
use App\Http\Controllers\Transaksi\PengadaanController;
use App\Http\Controllers\Transaksi\PenghapusanController;
use App\Http\Controllers\Transaksi\PenyusutanController;
use App\Http\Controllers\Transaksi\PerbaikanController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Autentikasi
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('masuk', [LoginController::class, 'create'])->name('login');
    Route::post('masuk', [LoginController::class, 'store'])->name('login.simpan');
});

Route::middleware('auth')->group(function () {
    Route::post('keluar', [LoginController::class, 'destroy'])->name('logout');
    Route::get('ganti-kata-sandi', [GantiPasswordController::class, 'edit'])->name('password.ganti');
    Route::put('ganti-kata-sandi', [GantiPasswordController::class, 'update'])->name('password.ganti.simpan');
});

/*
|--------------------------------------------------------------------------
| Aplikasi (hanya Sarpras & Kepala Sekolah; hak akses rinci di Policy)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'aktif', 'wajib.ganti.password'])->group(function () {
    Route::get('/', DasborController::class)->name('dasbor');
    Route::get('cari', CariController::class)->name('cari');

    // ---------------- Master data ----------------
    Route::prefix('master')->name('master.')->group(function () {
        Route::resource('aset', AsetController::class);
        Route::resource('kategori-aset', KategoriAsetController::class)
            ->parameters(['kategori-aset' => 'kategoriAset'])->except('show');
        Route::resource('ruangan', RuanganController::class)
            ->parameters(['ruangan' => 'ruangan'])->except('show');
        Route::resource('peminjam', PeminjamController::class)
            ->parameters(['peminjam' => 'peminjam']);
        Route::resource('sumber-dana', SumberDanaController::class)
            ->parameters(['sumber-dana' => 'sumberDana'])->except('show');
        Route::resource('akun', AkunController::class)
            ->parameters(['akun' => 'akun'])->except('show');

        Route::get('impor/{jenis}', [ImporController::class, 'form'])->whereIn('jenis', ['peminjam', 'aset'])->name('impor.form');
        Route::get('impor/{jenis}/templat', [ImporController::class, 'templat'])->whereIn('jenis', ['peminjam', 'aset'])->name('impor.templat');
        Route::post('impor/{jenis}', [ImporController::class, 'proses'])->whereIn('jenis', ['peminjam', 'aset'])->name('impor.proses');
    });

    // ---------------- Transaksi ----------------
    Route::prefix('transaksi')->name('transaksi.')->group(function () {
        Route::resource('pengadaan', PengadaanController::class)->parameters(['pengadaan' => 'pengadaan']);
        Route::controller(PengadaanController::class)->prefix('pengadaan/{pengadaan}')->name('pengadaan.')->group(function () {
            Route::post('ajukan', 'ajukan')->name('ajukan');
            Route::post('setujui', 'setujui')->name('setujui');
            Route::post('tolak', 'tolak')->name('tolak');
            Route::post('terima-barang', 'terimaBarang')->name('terima-barang');
            Route::post('bayar', 'bayar')->name('bayar');
        });

        Route::resource('peminjaman', PeminjamanController::class)->parameters(['peminjaman' => 'peminjaman']);
        Route::controller(PeminjamanController::class)->prefix('peminjaman/{peminjaman}')->name('peminjaman.')->group(function () {
            Route::post('tolak', 'tolak')->name('tolak');
            Route::post('serahkan', 'serahkan')->name('serahkan');
            Route::post('kembalikan', 'kembalikan')->name('kembalikan');
        });

        Route::resource('perbaikan', PerbaikanController::class)->parameters(['perbaikan' => 'perbaikan']);
        Route::controller(PerbaikanController::class)->prefix('perbaikan/{perbaikan}')->name('perbaikan.')->group(function () {
            Route::post('kirim', 'kirim')->name('kirim');
            Route::post('selesaikan', 'selesaikan')->name('selesaikan');
        });

        Route::get('penyusutan', [PenyusutanController::class, 'index'])->name('penyusutan.index');
        Route::post('penyusutan/jalankan', [PenyusutanController::class, 'jalankan'])->name('penyusutan.jalankan');

        Route::get('penghapusan/rekomendasi', [PenghapusanController::class, 'rekomendasi'])->name('penghapusan.rekomendasi');
        Route::post('penghapusan/hitung-skor', [PenghapusanController::class, 'hitungSkor'])->name('penghapusan.hitung-skor');
        Route::resource('penghapusan', PenghapusanController::class)->parameters(['penghapusan' => 'penghapusan']);
        Route::controller(PenghapusanController::class)->prefix('penghapusan/{penghapusan}')->name('penghapusan.')->group(function () {
            Route::post('setujui', 'setujui')->name('setujui');
            Route::post('tolak', 'tolak')->name('tolak');
        });
    });

    // ---------------- Jurnal & audit ----------------
    Route::get('jurnal', [JurnalController::class, 'index'])->name('jurnal.index');
    Route::post('jurnal/posting-draf', [JurnalController::class, 'postingSemuaDraf'])->name('jurnal.posting-draf');
    Route::get('jurnal/{jurnal}', [JurnalController::class, 'show'])->name('jurnal.show');
    Route::post('jurnal/{jurnal}/perbarui-draf', [JurnalController::class, 'perbaruiDraf'])->name('jurnal.perbarui-draf');

    Route::get('log-aktivitas', [LogAktivitasController::class, 'index'])->name('log-aktivitas.index');

    // ---------------- Laporan ----------------
    Route::prefix('laporan')->name('laporan.')->middleware('can:laporan.lihat')->controller(LaporanController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::redirect('akuntansi', '/laporan/nilai-aset')->name('akuntansi');
        Route::get('nilai-aset', 'nilaiAset')->name('nilai-aset');
        Route::get('jurnal-umum', 'jurnalUmum')->name('jurnal-umum');
        Route::get('penyusutan', 'penyusutan')->name('penyusutan');
        Route::get('manajemen-aset', 'manajemenAset')->name('manajemen-aset');
    });
});
