@props([
    'judul',
    'pesan',
    'difilter' => false,
    'aturUlang' => null,
    'ikon' => 'inbox',
])

{{-- Keadaan kosong (prototipe S13): ilustrasi, judul, langkah pertama, tombol aksi. --}}
<div class="flex flex-col items-center px-6 py-14 text-center">
    <span class="relative mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-sorot" aria-hidden="true">
        <span class="absolute inset-2 rounded-full bg-aksi-lembut"></span>
        <x-ikon :nama="$difilter ? 'magnifying-glass' : $ikon" class="relative h-9 w-9 text-aksi" />
    </span>
    @if ($difilter)
        <h2 class="text-lg font-bold">Tidak ada hasil untuk filter ini</h2>
        <p class="mt-1 max-w-xl text-sm text-teks-sekunder">Ubah kata kunci atau hapus sebagian filter yang sedang dipakai untuk melihat data lain.</p>
        @if ($aturUlang)
            <div class="mt-5 flex flex-wrap justify-center gap-2">
                <a href="{{ $aturUlang }}" class="tombol-bahaya"><x-ikon nama="x-mark" class="h-4 w-4" /> Hapus semua filter</a>
                {{ $slot }}
            </div>
        @endif
    @else
        <h2 class="text-lg font-bold">{{ $judul }}</h2>
        <p class="mt-1 max-w-xl text-sm text-teks-sekunder">{{ $pesan }}</p>
        @if (trim($slot) !== '')
            <div class="mt-5 flex flex-wrap justify-center gap-2">{{ $slot }}</div>
        @endif
    @endif
</div>
