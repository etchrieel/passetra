<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi PASSETRA — Sistem Manajemen Aset SMA Pasundan 4 Bandung
|--------------------------------------------------------------------------
|
| Semua nilai yang BELUM ditetapkan sekolah (format penomoran, lama pinjam,
| bobot penilaian penghapusan, dll.) sengaja diletakkan di sini, bukan di
| kode, agar dapat diubah tanpa menyentuh logika aplikasi. Setiap nilai
| bertanda "ASUMSI" wajib dikonfirmasi ke sekolah sebelum dipakai resmi;
| nilai bertanda "DITETAPKAN SEKOLAH" sudah dikonfirmasi.
|
| Setelah mengubah berkas ini di server produksi, jalankan:
|   php artisan config:clear
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Identitas sekolah (kop laporan)
    |--------------------------------------------------------------------------
    */
    'sekolah' => [
        'nama' => env('PASSETRA_NAMA_SEKOLAH', ''),
        'alamat' => env('PASSETRA_ALAMAT_SEKOLAH', ''),
        'telepon' => env('PASSETRA_TELEPON_SEKOLAH', ''),
        'kota' => env('PASSETRA_KOTA_SEKOLAH', ''),
        // Berkas logo diletakkan di storage/app/public; kosong = kop tanpa logo.
        'logo' => env('PASSETRA_LOGO_SEKOLAH', 'kop/logo.png'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Akun awal (dibaca DatabaseSeeder dari .env)
    |--------------------------------------------------------------------------
    | Nama dan kata sandi TIDAK ditulis di kode. Seeder menolak berjalan bila
    | nilai di .env kosong. Akun dibuat dengan tanda wajib_ganti_password.
    */
    'akun_awal' => [
        'sarpras' => [
            'nama' => env('PASSETRA_SARPRAS_NAMA'),
            'username' => env('PASSETRA_SARPRAS_USERNAME'),
            'password' => env('PASSETRA_SARPRAS_PASSWORD'),
        ],
        'kepala_sekolah' => [
            'nama' => env('PASSETRA_KEPSEK_NAMA'),
            'username' => env('PASSETRA_KEPSEK_USERNAME'),
            'password' => env('PASSETRA_KEPSEK_PASSWORD'),
        ],
        'panjang_password_minimal' => 8,
    ],

    /*
    |--------------------------------------------------------------------------
    | Penomoran otomatis
    |--------------------------------------------------------------------------
    | DITETAPKAN SEKOLAH: format di bawah dipakai; nomor urut direset tiap tahun.
    |
    | Token yang dikenali PenomoranService:
    |   {PREFIX}   nilai 'prefix'
    |   {TAHUN}    tahun 4 digit dari tanggal transaksi
    |   {BULAN}    bulan 2 digit dari tanggal transaksi
    |   {ROMAWI}   bulan dalam angka Romawi
    |   {KATEGORI} kode kategori aset (khusus kode aset)
    |   {NOMOR}    nomor urut, diberi nol di depan sepanjang 'panjang'
    |
    | 'reset': 'tahunan' | 'bulanan' | 'tidak_pernah'
    | 'per_kategori': true = nomor urut dihitung terpisah per kategori aset.
    */
    'penomoran' => [
        'pengadaan' => [
            'prefix' => 'PGD',
            'format' => '{PREFIX}/{TAHUN}/{BULAN}/{NOMOR}',
            'panjang' => 4,
            'reset' => 'tahunan',
        ],
        'peminjaman' => [
            'prefix' => 'PJM',
            'format' => '{PREFIX}/{TAHUN}/{BULAN}/{NOMOR}',
            'panjang' => 4,
            'reset' => 'tahunan',
        ],
        'perbaikan' => [
            'prefix' => 'PRB',
            'format' => '{PREFIX}/{TAHUN}/{BULAN}/{NOMOR}',
            'panjang' => 4,
            'reset' => 'tahunan',
        ],
        'penghapusan' => [
            'prefix' => 'PHP',
            'format' => '{PREFIX}/{TAHUN}/{BULAN}/{NOMOR}',
            'panjang' => 4,
            'reset' => 'tahunan',
        ],
        'jurnal' => [
            'prefix' => 'JU',
            'format' => '{PREFIX}/{TAHUN}/{BULAN}/{NOMOR}',
            'panjang' => 5,
            'reset' => 'tahunan',
        ],
        'aset' => [
            'prefix' => 'AST',
            'format' => '{KATEGORI}.{TAHUN}.{NOMOR}',
            'panjang' => 4,
            'reset' => 'tahunan',
            'per_kategori' => true,
        ],
        'laporan' => [
            'prefix' => 'LAP-ASET',
            'format' => '{NOMOR}/{PREFIX}/{ROMAWI}/{TAHUN}',
            'panjang' => 3,
            'reset' => 'tahunan',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Peminjaman
    |--------------------------------------------------------------------------
    */
    'peminjaman' => [
        // DITETAPKAN SEKOLAH: lama pinjam maksimal 3 hari untuk semua jenis
        // peminjam (dihitung dari tanggal pinjam s.d. jatuh tempo, inklusif).
        // Tidak ada lama pinjam minimal.
        'lama_pinjam_maksimal_hari' => [
            'siswa' => 3,
            'guru' => 3,
            'tenaga_kependidikan' => 3,
        ],
        // DITETAPKAN SEKOLAH: guru penanggung jawab untuk siswa TIDAK wajib (boleh diisi).
        'siswa_wajib_penanggung_jawab' => false,
        // DITETAPKAN SEKOLAH: siswa boleh meminjam semua kategori aset.
        // Kosong = semua kategori boleh (biarkan kosong).
        'kategori_boleh_dipinjam_siswa' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Penyusutan (garis lurus, bulanan)
    |--------------------------------------------------------------------------
    */
    'penyusutan' => [
        // DITETAPKAN SEKOLAH: penyusutan per tahun, penuh mulai tahun setelah
        // tahun perolehan (tahun perolehan tidak disusutkan).
        // DITETAPKAN SEKOLAH: penyusutan diproses & dijurnal setahun sekali.
        // Tanggal (di bulan Januari) & jam command terjadwal `passetra:penyusutan`
        // berjalan untuk memproses tahun sebelumnya.
        'jadwal_tanggal' => 1,
        'jadwal_jam' => '01:00',
        // Pembulatan nilai penyusutan per tahun (angka di belakang koma).
        'presisi' => 2,
    ],

    /*
    |--------------------------------------------------------------------------
    | Penilaian rekomendasi penghapusan ("AI")
    |--------------------------------------------------------------------------
    | Penilai berbobot deterministik; TIDAK memanggil layanan AI eksternal.
    | Skor tiap faktor 0–100 (makin tinggi = makin layak dihapus), lalu
    | dikalikan bobot. Jumlah bobot wajib 100.
    |
    | DITETAPKAN SEKOLAH: bobot 30/25/20/15/10.
    */
    'penilaian_penghapusan' => [
        'versi' => '1',

        'bobot' => [
            'kondisi' => 30,
            'umur' => 25,
            'biaya_perbaikan' => 20,
            'nilai_buku' => 15,
            'frekuensi_pemakaian' => 10,
        ],

        'faktor' => [
            // Skor per kondisi aset.
            'kondisi' => [
                'baik' => 0,
                'rusak_ringan' => 50,
                'rusak_berat' => 100,
            ],
            // Skor = min(100, (umur_bulan / umur_ekonomis_bulan) / rasio_penuh × 100).
            'umur' => [
                'rasio_penuh' => 1.0,
            ],
            // Skor = min(100, (total_biaya_perbaikan / nilai_perolehan) / rasio_penuh × 100).
            // DITETAPKAN SEKOLAH: biaya perbaikan ≥ 50% nilai perolehan = skor penuh.
            'biaya_perbaikan' => [
                'rasio_penuh' => 0.5,
            ],
            // Skor = (1 − nilai_buku / nilai_perolehan) × 100.
            'nilai_buku' => [],
            // Skor = max(0, 100 − jumlah_peminjaman / jumlah_penuh × 100)
            // dihitung dalam rentang 'bulan_terakhir'.
            // DITETAPKAN SEKOLAH: 12 peminjaman dalam 12 bulan = pemakaian penuh.
            'frekuensi_pemakaian' => [
                'bulan_terakhir' => 12,
                'jumlah_penuh' => 12,
            ],
        ],

        // DITETAPKAN SEKOLAH: ≥ 70 disarankan dihapus, 40–69 dipertimbangkan, < 40 dipertahankan.
        'ambang' => [
            'disarankan_dihapus' => 70,
            'dipertimbangkan' => 40,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Tampilan daftar
    |--------------------------------------------------------------------------
    */
    'per_halaman' => 15,
    'pilihan_per_halaman' => [15, 30, 50, 100],

];
