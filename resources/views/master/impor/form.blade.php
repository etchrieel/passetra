@php
    $peminjam = $jenis === 'peminjam';
    $judul = $peminjam ? 'Impor peminjam dari Excel' : 'Impor aset lama dari Excel';
    $kembali = $peminjam ? route('master.peminjam.index') : route('master.aset.index');
    $kolom = $peminjam
        ? [
            ['jenis', 'Wajib', '"siswa", "guru", atau "tenaga kependidikan"'],
            ['nomor_induk', 'Wajib', 'NIS/NISN (siswa) atau NIP/NIY (guru & tenaga kependidikan)'],
            ['nama', 'Wajib', 'Nama lengkap'],
            ['kelas', 'Wajib untuk siswa', 'Mis. X A'],
            ['jabatan_atau_unit', 'Opsional', 'Untuk guru & tenaga kependidikan'],
            ['no_hp', 'Opsional', 'Angka, spasi, + atau -'],
            ['aktif', 'Opsional', '"ya" atau "tidak"; kosong = ya'],
        ]
        : [
            ['kode', 'Opsional', 'Kosong = dibuat otomatis; diisi = kode lama yang tertempel di barang'],
            ['nama', 'Wajib', 'Nama aset'],
            ['kode_kategori', 'Wajib', 'Kode dari Master data → Kategori aset'],
            ['kode_ruangan', 'Opsional', 'Kode dari Master data → Ruangan'],
            ['kode_sumber_dana', 'Opsional', 'Kode dari Master data → Sumber dana'],
            ['merek, nomor_seri, spesifikasi, keterangan', 'Opsional', 'Teks bebas'],
            ['tanggal_perolehan', 'Wajib', 'TAHUN-BULAN-TANGGAL, mis. 2020-07-15'],
            ['nilai_perolehan', 'Wajib', 'Rupiah tanpa titik, mis. 1500000'],
            ['nilai_residu', 'Opsional', 'Kosong = 0'],
            ['kategori_penyusutan', 'Disarankan', 'Isi 1, 2, 3, 4 (kelompok), "permanen" atau "tidak permanen" (bangunan); kosong = umur default kategori'],
            ['akumulasi_penyusutan_awal', 'Opsional', 'Kosong = dihitung otomatis s.d. akhir bulan lalu'],
            ['kondisi', 'Opsional', '"baik", "rusak ringan", atau "rusak berat"; kosong = baik'],
        ];
@endphp

<x-layouts.app :judul="$judul"
               :remah="[['label' => 'Master data'], ['label' => $peminjam ? 'Peminjam' : 'Aset', 'url' => $kembali], ['label' => 'Impor']]">
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <x-kartu judul="Unggah berkas" class="xl:col-span-1">
            <ol class="mb-5 list-decimal space-y-2 pl-5 text-sm text-teks-sekunder">
                <li>Unduh templat, lalu isi data mulai baris 2.</li>
                <li>Simpan sebagai .xlsx, lalu unggah di sini.</li>
                <li>Bila ada satu baris salah, <strong>tidak ada</strong> data yang disimpan; perbaiki baris yang disebutkan lalu unggah ulang.</li>
                <li>Mengunggah ulang data yang sama memperbarui data lama, tidak membuat data ganda.</li>
            </ol>
            <a href="{{ route('master.impor.templat', $jenis) }}" class="tombol-sekunder mb-5 w-full">
                <x-ikon nama="arrow-down-tray" class="h-5 w-5" /> Unduh templat Excel
            </a>

            <form method="POST" action="{{ route('master.impor.proses', $jenis) }}" enctype="multipart/form-data" novalidate class="space-y-4">
                @csrf
                <x-isian.teks nama="berkas" label="Berkas Excel" tipe="file" accept=".xlsx,.xls,.csv" wajib petunjuk="Format .xlsx, .xls, atau .csv; maksimal 5 MB." />
                <button type="submit" class="tombol-utama w-full"><x-ikon nama="arrow-up-tray" class="h-5 w-5" /> Impor</button>
            </form>
        </x-kartu>

        <div class="space-y-6 xl:col-span-2">
            @if (session('galat_impor'))
                <section role="alert" class="kartu border-bahaya p-5">
                    <h2 class="flex items-center gap-2 text-lg font-bold text-bahaya"><x-ikon nama="x-circle" class="h-5 w-5" /> Kesalahan per baris</h2>
                    <ul class="mt-3 max-h-96 list-disc space-y-1 overflow-y-auto pl-5 text-sm">
                        @foreach (session('galat_impor') as $g)
                            <li>{{ $g }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <x-kartu judul="Kolom templat">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <caption class="sr-only">Penjelasan kolom templat impor</caption>
                        <thead class="border-b border-garis text-left text-teks-sekunder">
                            <tr>
                                <th scope="col" class="py-2 pr-4">Kolom</th>
                                <th scope="col" class="py-2 pr-4">Keharusan</th>
                                <th scope="col" class="py-2">Isi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-garis">
                            @foreach ($kolom as [$nama, $wajib, $isi])
                                <tr>
                                    <td class="py-2 pr-4 font-mono">{{ $nama }}</td>
                                    <td class="py-2 pr-4">{{ $wajib }}</td>
                                    <td class="py-2 text-teks-sekunder">{{ $isi }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-kartu>
        </div>
    </div>
</x-layouts.app>
