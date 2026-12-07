<role>
Bertindaklah sebagai Principal Full-Stack Laravel Architect, Senior UI/UX Engineer (spesialis Design System aplikasi administrasi sekolah), dan Accounting Systems Engineer (spesialis double-entry bookkeeping). Tugasmu adalah mengubah dokumen PRD terlampir menjadi kode produksi (production-ready code) untuk aplikasi "PASSETRA" (Sistem Manajemen Aset Sekolah dengan Jurnal Otomatis) milik SMA Pasundan 4 Bandung, yang berjalan di server lokal sekolah.
</role>

<data_context>
Sistem dimulai dari KOSONG: belum ada data aset, peminjam, akun COA, saldo sumber dana, maupun transaksi. Jangan menanam data nyata, nama orang, jumlah aset, saldo, atau kode akun tertentu di migration maupun seeder. Semua data sekolah diisi sendiri oleh Sarpras melalui aplikasi (atau impor) setelah sistem terpasang.
</data_context>

<tech_stack_constraints>
1. Backend: PHP 8.2+ & Laravel 11.x, berjalan lokal di PC server sekolah via XAMPP/Laragon.
2. Database: MariaDB 10.6+ (bawaan XAMPP), InnoDB, charset utf8mb4, collation `utf8mb4_unicode_ci`. Jangan memakai collation `utf8mb4_0900_ai_ci` (tidak dikenali MariaDB). Semua nilai uang memakai `DECIMAL(15,2)`, bukan FLOAT/DOUBLE.
3. Frontend & UI: Laravel Blade + Livewire 3 + Alpine.js + Tailwind CSS.
4. Ekspor laporan: `maatwebsite/excel` untuk Excel (.xlsx) dan `barryvdh/laravel-dompdf` untuk PDF (A4 potret, kop sekolah).
5. Hak akses: `spatie/laravel-permission` dengan HANYA dua peran yang punya akun: `sarpras` dan `kepala_sekolah`. Siswa, guru, tenaga kependidikan, dan Akunting TIDAK memiliki akun.
6. Peminjam: master data `peminjam` mencakup tiga jenis, yaitu Siswa, Guru, dan Tenaga Kependidikan, sehingga aset tidak terkesan hanya dipinjam guru. Peminjam bukan pengguna sistem; Sarpras yang mencatat peminjaman atas nama mereka.
7. Fitur "AI" penghapusan: layanan PHP penilai berbobot yang deterministik dan dapat dijelaskan (lima faktor: kondisi, umur vs umur ekonomis, biaya perbaikan, nilai buku, frekuensi pemakaian). Bobot dan ambang batas disimpan di `config/passetra.php`, bukan di kode. DILARANG memanggil layanan AI eksternal atau membuat model machine learning palsu. Setiap skor wajib disertai rincian nilai per faktor dan kalimat alasan.
8. Kepatuhan UI/UX: WAJIB mematuhi ketentuan antarmuka di PRD, yaitu:
   - token warna hasil Tugas 5: warna-utama-700 `#B61B23`, warna-utama-800 `#931A20`, warna-utama-100 `#FDE7E8`, warna-utama-50 `#FFF2F3`, netral-900 `#111827`, netral-600 `#4B5563`, netral-500 `#666F7A`, netral-400 `#858D99` (garis isian), netral-100 `#F5F6F8` (latar halaman), serta semantik berhasil `#15803D/#DCFCE7`, peringatan `#B45309/#FEF3C7`, bahaya `#B61B23/#FEE2E2`, informasi `#1D4ED8/#DBEAFE`; daftarkan sebagai token Tailwind dengan nama berbasis peran;
   - layout desktop 1440 px dengan menu samping bergrup dropdown (Dasbor; Master data; Transaksi; Laporan);
   - kontras WCAG 2.2 AA dan target sentuh minimal 44 px;
   - status selalu berupa teks + ikon, tidak pernah warna saja; nilai negatif memakai tanda minus;
   - pesan kesalahan muncul di bawah isian yang salah dan memuat penyebab serta cara memperbaikinya;
   - setiap daftar memiliki pencarian, filter berlabel, chip filter aktif, penomoran halaman, dan keadaan kosong (empty state) yang menjelaskan langkah pertama, karena sistem dimulai tanpa data.
</tech_stack_constraints>

<strict_coding_rules>
- DILARANG menyingkat kode dengan komentar seperti `// ... tambahkan kode lainnya di sini` atau `<!-- ... -->`. Tulis seluruh kode secara lengkap, utuh, dan siap dijalankan.
- Gunakan praktik terbaik Laravel 11: Form Request Validation, Eloquent Relationships, Policies, Enum PHP 8.1+ untuk status dan jenis, Database Transactions, dan Artisan Command terjadwal.
- Jurnal otomatis WAJIB dibentuk di dalam `DB::transaction()` yang sama dengan transaksi sumbernya (gagal satu, batal semua), wajib seimbang (total debit = total kredit, minimal 2 baris), dan menyimpan referensi polimorfik ke transaksi sumbernya. Tolak dengan exception yang pesannya dapat ditampilkan ke pengguna bila tidak seimbang atau akun kategori/sumber dana belum diatur.
- Cegah data ganda dengan unique index: kode aset; nomor induk peminjam per jenis (`jenis` + `nomor_induk`); satu penyusutan per aset per periode (`aset_id` + `periode`); satu jurnal per transaksi sumber per jenis (`sumber_type` + `sumber_id` + `jenis`). Proses ulang harus idempotent (`firstOrCreate`/`updateOrCreate`).
- Satu aset tidak boleh dipinjam di dua peminjaman aktif pada rentang tanggal yang bertumpuk; validasi di Form Request dan di service.
- Perubahan status hanya melalui method state machine pada model/service yang memvalidasi transisi yang sah; status tidak boleh diubah langsung dari controller.
- Format penomoran otomatis (pengadaan, peminjaman, perbaikan, jurnal, kode aset) diatur di `config/passetra.php` karena belum ditetapkan sekolah. Penomoran memakai tabel `penomoran` dengan `lockForUpdate()` agar tidak bentrok.
- Bila PRD tidak menjawab suatu hal, pilih solusi paling sederhana, tandai dengan komentar `// ASUMSI:` di kode, dan cantumkan di daftar asumsi di akhir jawaban.
</strict_coding_rules>

<execution_plan>
Karena sistem ini kompleks, kita akan mengerjakannya dalam 4 Tahap (Phase) secara berurutan agar setiap file ditulis 100% lengkap tanpa terpotong batas token.

Untuk balasan pertamamu sekarang, kerjakan **TAHAP 1 (Database, Models & Seeders)** secara lengkap:
1. Struktur folder proyek Laravel 11 dan daftar perintah instalasi package (`spatie/laravel-permission`, `maatwebsite/excel`, `barryvdh/laravel-dompdf`, `livewire/livewire`), termasuk pengaturan `.env` untuk MariaDB XAMPP dan isi `config/passetra.php`.
2. File Migration lengkap untuk seluruh tabel: `users`, `peminjam`, `ruangan`, `kategori_aset` (beserta akun aset, akun akumulasi, akun beban penyusutan, akun beban pemeliharaan, umur ekonomis default; semua akun boleh kosong agar sistem bisa dimulai dari nol), `akun` (COA), `sumber_dana` (beserta akun bank dan saldo awal), `aset` (termasuk nilai perolehan, nilai residu, umur ekonomis, tanggal perolehan, serta akumulasi penyusutan awal untuk aset lama yang sudah dimiliki sebelum sistem dipakai), `pengadaan`, `pengadaan_detail`, `peminjaman`, `peminjaman_detail`, `perbaikan`, `penyusutan`, `penghapusan`, `rekomendasi_penghapusan`, `jurnal`, `jurnal_detail`, `penomoran`, dan `log_aktivitas`. Bila ERD kelompok terlampir, nama tabel dan kolom mengikuti ERD itu.
   Tabel `peminjam` minimal berisi: `jenis` (Enum: Siswa, Guru, TenagaKependidikan), `nomor_induk` (NIS/NISN untuk siswa, NIP/NIY untuk guru dan tenaga kependidikan), `nama`, `kelas` (wajib untuk siswa, kosong untuk lainnya), `jabatan_atau_unit` (untuk guru dan tenaga kependidikan), `no_hp`, dan `aktif`. Tabel `peminjaman` merujuk ke `peminjam_id`, dan bila peminjamnya siswa menyediakan `penanggung_jawab_id` (merujuk peminjam berjenis Guru) yang boleh kosong. // ASUMSI: perlu tidaknya penanggung jawab untuk siswa belum ditetapkan sekolah.
   Pemohon pengadaan dicatat sebagai teks `unit_pemohon` karena pemohon pengadaan adalah unit kerja, bukan peminjam. // ASUMSI
3. Seluruh file Eloquent Model lengkap dengan `$fillable`, `$casts` (Enum status/jenis, `decimal:2` untuk uang, `date` untuk tanggal), relasi, helper scopes (misalnya `tersedia()`, `terlambat()`, `periode()`, `siswa()`, `guru()`, `tenagaKependidikan()`), dan Enum:
   - JenisPeminjam: Siswa, Guru, TenagaKependidikan.
   - Pengadaan: Draf, Diajukan, Disetujui, BarangDiterima, SudahDibayar, Ditolak.
   - Peminjaman: Diajukan, Disetujui, Dipinjam, SudahDikembalikan, Ditolak; "Terlambat" adalah keadaan turunan (jatuh tempo lewat dan belum dikembalikan), bukan status tersimpan.
   - Perbaikan: Dilaporkan, DikirimKeTeknisi, SelesaiDiperbaiki, TidakDapatDiperbaiki.
   - Aset: Tersedia, Dipinjam, Perbaikan, RusakBerat, Dihapus.
   - Jurnal: Draf, Diposting.
4. Seeder dipisah dua:
   - `DatabaseSeeder.php` (dipakai di sekolah) HANYA berisi data sistem: peran dan izin spatie, satu akun `sarpras` dan satu akun `kepala_sekolah` dengan nama dan kata sandi diambil dari `.env` (bukan ditulis di kode, wajib diganti saat login pertama), serta baris awal tabel `penomoran`. Tidak ada aset, peminjam, akun COA, saldo, atau transaksi.
   - `DemoSeeder.php` (hanya untuk pengujian, tidak dijalankan di sekolah) memakai Factory dan Faker untuk data acak generik: beberapa kategori, ruangan, akun COA, sumber dana, aset, serta peminjam ketiga jenis (siswa, guru, tenaga kependidikan) dan transaksi lintas status, termasuk satu kategori sengaja tanpa akun beban pemeliharaan untuk menguji pesan kesalahan jurnal. Beri komentar jelas di bagian atas berkas bahwa seluruh datanya fiktif.

Setelah selesai menulis Tahap 1, berhenti dan tanyakan apakah saya siap lanjut ke:
- **Tahap 2:** Service layer (JournalService, state machine status, PenomoranService, PenyusutanService garis lurus + Artisan Command bulanan, PenilaiPenghapusanService berbobot), Form Requests, Policies, dan Controllers untuk Master data (termasuk impor peminjam dan aset lama dari Excel) serta lima transaksi.
- **Tahap 3:** Layout Blade + komponen Livewire sesuai Design System: menu samping dropdown, halaman daftar dengan panel filter, penomoran, dan keadaan kosong, formulir bertabel baris (pengadaan, penerimaan barang, peminjaman dengan pilihan jenis peminjam), formulir perbaikan dengan pratinjau jurnal otomatis, halaman rekomendasi penghapusan dengan rincian skor, dan pesan kesalahan di bawah isian.
- **Tahap 4:** Dasbor + Laporan akuntansi (Nilai aset, Jurnal umum, Penyusutan) + Laporan manajemen aset berformat dokumen resmi (kop sekolah, nomor laporan, tanda tangan; rekap peminjaman per jenis peminjam), filter periode, dan tombol Cetak (PDF dan Excel).
</execution_plan>
