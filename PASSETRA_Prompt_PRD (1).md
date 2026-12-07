# Prompt Pembuatan PRD — PASSETRA

## Peran

Anda adalah Product Manager senior untuk sistem informasi sekolah. Tulis Product Requirements Document (PRD) dalam Bahasa Indonesia baku untuk sistem PASSETRA. Jangan mengarang fakta. Setiap hal yang tidak tercantum di bagian KONTEKS wajib ditandai [ASUMSI] dan dikumpulkan di bagian "Pertanyaan Terbuka".

## Konteks Produk

- Nama: PASSETRA — Sistem Manajemen Aset Sekolah.
- Klien: SMA Pasundan 4 Bandung (sekolah swasta).
- Keadaan data: BELUM ADA data aset, peminjam, maupun transaksi di sistem. Jumlah aset, saldo, nama orang, dan angka lain belum diketahui. Jangan memakai angka atau contoh data apa pun; bila perlu contoh, pakai placeholder seperti [JUMLAH ASET] atau [NAMA ASET].
- Masalah: pencatatan aset, peminjaman, perbaikan, penyusutan, dan penghapusan masih manual; jurnal akuntansi aset dibuat terpisah dan pengembalian asetnya sering terlambat.
- Tujuan: satu sistem web yang mencatat siklus hidup aset sekaligus membentuk jurnal akuntansi secara otomatis dari setiap transaksi yang mengubah nilai aset atau kas.

## Pengguna dan Peran

- Sarpras (Petugas Aset): mengelola master data aset, mencatat pengajuan pengadaan dan peminjaman atas nama pemohon, menyetujui dan menyerahkan peminjaman, menandai pengembalian, mencatat penerimaan barang, menyelesaikan perbaikan, menjalankan penyusutan bulanan, mengusulkan penghapusan.
- Kepala Sekolah: menyetujui pengadaan dan penghapusan, membaca laporan.
- Guru/Unit kerja, siswa, dan Akunting TIDAK memakai sistem. Peminjam aset bisa siswa, guru, atau tenaga kependidikan; semuanya tercatat di master data Peminjam. Pengajuan pengadaan dan peminjaman disampaikan di luar sistem lalu dicatat oleh Sarpras. Akunting hanya menerima hasil cetak laporan akuntansi.
- Karena Sarpras mencatat sekaligus menyetujui peminjaman, tuliskan risiko pemisahan tugas (segregation of duties) di bagian Risiko dan usulkan pengendaliannya; jangan menambah peran baru tanpa label [ASUMSI].

## Struktur Menu

1. Dasbor
2. Master data: Aset, Kategori aset, Ruangan, Peminjam (siswa, guru, tenaga kependidikan), Sumber dana, Akun (COA). (Tidak ada master data Pemasok; nama teknisi/bengkel diisi sebagai teks bebas.)
3. Transaksi: Pengadaan, Peminjaman, Perbaikan, Penyusutan, Penghapusan (dibantu AI).
4. Laporan: Laporan akuntansi (Nilai aset, Jurnal umum, Penyusutan) dan Laporan manajemen aset.

## Aturan Bisnis yang Sudah Ditetapkan

- Pengadaan, status: Draf → Diajukan → Disetujui → Barang diterima → Sudah dibayar (atau Ditolak). Saat barang diterima, setiap baris barang menjadi aset baru dengan kode otomatis [ASUMSI — format kode belum ditetapkan sekolah]. Jurnal dibentuk otomatis saat status Sudah dibayar (Dr Aset tetap per kategori, Kr Bank sesuai sumber dana). Pengajuan ditolak bila saldo sumber dana kurang dari total.
- Peminjaman, status: Diajukan → Disetujui → Dipinjam → Sudah dikembalikan; Terlambat muncul otomatis bila lewat jatuh tempo; Ditolak. Pengembalian BUKAN transaksi terpisah, melainkan perubahan status. Satu peminjaman bisa berisi banyak aset (tabel baris). Peminjam bisa siswa, guru, atau tenaga kependidikan; aturan khusus per jenis peminjam (misalnya batas lama pinjam, jenis aset yang boleh dipinjam siswa, atau perlunya guru penanggung jawab untuk siswa) [ASUMSI — belum ditetapkan sekolah]. Lama pinjam maksimal [ASUMSI — belum ditetapkan sekolah]. Peminjaman tidak membentuk jurnal.
- Perbaikan, status: Dilaporkan → Dikirim ke teknisi → Selesai diperbaiki / Tidak dapat diperbaiki. Biaya perbaikan > 0 membentuk jurnal otomatis (Dr Beban pemeliharaan dan perbaikan, Kr Kas/Bank). Jurnal gagal dibentuk bila kategori aset belum memiliki akun beban; data tetap tersimpan sebagai draf.
- Penyusutan: metode garis lurus, dijalankan per bulan; satu periode tidak boleh disusutkan dua kali; nilai buku tidak boleh turun di bawah nilai residu. Jurnal: Dr Beban penyusutan, Kr Akumulasi penyusutan.
- Penghapusan: AI memberi skor 0–100 dari lima faktor (kondisi, umur vs umur ekonomis, biaya perbaikan, nilai buku, frekuensi pemakaian). [ASUMSI — bobot 30/25/20/15/10 belum divalidasi]. Keputusan akhir ada di Kepala Sekolah; AI hanya memberi saran. Jurnal penghapusan dibentuk otomatis setelah disetujui.
- Jurnal: setiap jurnal otomatis wajib seimbang (total debit = total kredit, minimal 2 baris) dan menyimpan nomor transaksi sumbernya. Pembentukan jurnal berada dalam satu transaksi basis data dengan transaksi sumbernya: gagal satu, batal semua.
- Laporan: setiap laporan memiliki filter periode (rentang tanggal + pilihan cepat) dan tombol Cetak dengan dua pilihan, PDF dan Excel. Laporan manajemen aset berbentuk dokumen resmi (kop sekolah, nomor laporan, tanda tangan Kepala Sekolah dan Sarpras).

## Ketentuan Antarmuka (Sudah Dirancang)

- Web desktop 1440 px, menu samping dengan grup dropdown, bahasa Indonesia.
- Warna utama merah dari logo sekolah (#ED1B24; token tombol #B61B23); seluruh pasangan teks–latar lolos WCAG 2.2 AA. Status tidak pernah dibedakan oleh warna saja (selalu ada teks/ikon). Nilai negatif ditulis dengan tanda minus.
- Pesan kesalahan muncul di bawah isian yang salah dan memuat penyebab serta cara memperbaikinya.
- Setiap daftar memiliki pencarian, filter berlabel, chip filter aktif, dan penomoran halaman.

## Data Awal

- Sistem dimulai dari kosong. PRD wajib memuat kebutuhan pengisian data awal: input manual master data (kategori aset, ruangan, peminjam, sumber dana beserta saldo awal, akun COA) dan aset yang sudah dimiliki sekolah sebelum sistem dipakai.
- Cara pengisian aset lama (input satu per satu atau impor dari berkas Excel), saldo awal sumber dana, dan nilai buku/akumulasi penyusutan awal aset lama belum diputuskan; tandai [ASUMSI] dan masukkan ke Pertanyaan Terbuka.
- Indikator keberhasilan tidak boleh memakai angka dasar (baseline) dari data yang belum ada; tulis target sebagai [ASUMSI] atau ukur setelah data awal masuk.

## Struktur PRD yang Wajib

1. Ringkasan dan latar belakang masalah
2. Tujuan dan indikator keberhasilan (terukur; tandai [ASUMSI] bila angka target belum disepakati)
3. Ruang lingkup: masuk dan TIDAK masuk lingkup
4. Persona dan peran beserta hak akses (matriks peran × menu × aksi baca/tambah/ubah/hapus/setujui)
5. Kebutuhan fungsional per modul, format: ID (FR-xx), deskripsi, aktor, prioritas MoSCoW, kriteria penerimaan dalam format Given–When–Then
6. Alur status setiap transaksi (tabel status, pemicu perubahan, siapa yang memicu)
7. Aturan pembentukan jurnal otomatis (tabel: transaksi, pemicu, akun debit, akun kredit, nilai)
8. Kebutuhan data (entitas utama dan atribut kunci; jangan menambah entitas di luar konteks tanpa label [ASUMSI]) beserta kebutuhan pengisian data awal
9. Kebutuhan laporan (isi, filter, format cetak)
10. Kebutuhan nonfungsional: keamanan, kinerja, ketersediaan, audit trail, aksesibilitas (WCAG 2.2 AA), cadangan data
11. Fitur AI: tujuan, masukan, keluaran, batasan, penjelasan skor kepada pengguna, risiko bias, kendali manusia
12. Asumsi, ketergantungan, dan risiko
13. Pertanyaan Terbuka (seluruh [ASUMSI] dikumpulkan di sini)
14. Rencana rilis bertahap (MVP lalu tahap berikutnya)

## Aturan Penulisan

- Satu kebutuhan = satu kalimat yang dapat diuji; hindari kata "cepat", "mudah", "user-friendly" tanpa ukuran.
- Pakai tabel untuk matriks, status, dan jurnal.
- Jangan menulis kode program dan jangan memilih teknologi kecuali di bagian asumsi.
- Bila ada aturan bisnis yang saling bertentangan, tulis pertentangannya; jangan memilih sendiri.
