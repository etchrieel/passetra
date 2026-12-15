@php
    $daftar = [
        ['Nilai aset', 'Nilai perolehan, penyusutan periode, akumulasi, dan nilai buku per kategori.', 'laporan.nilai-aset', 'banknotes', 'Keuangan aset'],
        ['Jurnal umum', 'Seluruh jurnal otomatis yang sudah diposting beserta total debit dan kredit.', 'laporan.jurnal-umum', 'book-open', 'Keuangan aset'],
        ['Penyusutan', 'Penyusutan garis lurus per aset dan rekap per tahun.', 'laporan.penyusutan', 'arrow-trending-down', 'Keuangan aset'],
        ['Manajemen aset', 'Dokumen resmi berkop sekolah: ringkasan aset, pengadaan, peminjaman per jenis peminjam, perbaikan, penghapusan; dengan tanda tangan.', 'laporan.manajemen-aset', 'document-check', 'Manajemen'],
    ];
@endphp

<x-layouts.app judul="Laporan" :remah="[['label' => 'Laporan']]">
    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
        @foreach ($daftar as [$nama, $isi, $route, $ikon, $kelompok])
            <a href="{{ route($route) }}" class="kartu flex gap-4 p-5 hover:border-aksi">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-sorot"><x-ikon :nama="$ikon" class="h-6 w-6 text-aksi" /></span>
                <span>
                    <span class="text-xs font-semibold uppercase tracking-wide text-teks-sekunder">Laporan {{ mb_strtolower($kelompok) }}</span>
                    <span class="block text-lg font-bold">{{ $nama }}</span>
                    <span class="block text-sm text-teks-sekunder">{{ $isi }}</span>
                </span>
            </a>
        @endforeach
    </div>
</x-layouts.app>
