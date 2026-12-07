<x-layouts.app judul="Hasil pencarian" :deskripsi="$q !== '' ? 'Kata kunci: “'.$q.'”' : 'Ketik minimal 2 huruf di kotak pencarian di atas.'" :remah="[['label' => 'Pencarian']]">
    @if (mb_strlen($q) < 2)
        <section class="kartu">
            <x-daftar.kosong judul="Mulai mencari" pesan="Cari kode/nama aset, ruangan, nama atau nomor induk peminjam, maupun nomor transaksi (pengadaan, peminjaman, perbaikan, penghapusan, jurnal). Tekan / untuk langsung ke kotak pencarian." ikon="magnifying-glass" />
        </section>
    @elseif ($hasil === [])
        <section class="kartu">
            <x-daftar.kosong :judul="'Tidak ditemukan untuk “'.$q.'”'" pesan="Periksa ejaan, coba sebagian kode (mis. PJM-2026), atau cari dari halaman daftar dengan filter." ikon="magnifying-glass" />
        </section>
    @else
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            @foreach ($hasil as $kelompok => $baris)
                <x-kartu :judul="$kelompok">
                    <ul class="-my-2 divide-y divide-garis">
                        @foreach ($baris as $b)
                            <li>
                                <a href="{{ $b['url'] }}" class="flex min-h-11 flex-col justify-center py-2 hover:text-aksi">
                                    <span class="font-semibold">{{ $b['judul'] }}</span>
                                    <span class="text-sm text-teks-sekunder">{{ $b['keterangan'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </x-kartu>
            @endforeach
        </div>
    @endif
</x-layouts.app>
