@props([
    'label' => 'Simpan',   {{-- teks tombol utama --}}
    'batal' => null,       {{-- URL tombol Batal; null = tanpa tombol Batal --}}
    'ikon' => null,
])

{{-- Baris tombol formulir yang seragam: rata kanan, Batal lalu tombol utama, lebar minimum sama. --}}
<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center justify-end gap-3 border-t border-garis-tegas pt-5']) }}>
    {{ $slot }}
    @if ($batal)
        <a href="{{ $batal }}" class="tombol-sekunder min-w-32">Batal</a>
    @endif
    <button type="submit" class="tombol-utama min-w-32">
        @if ($ikon)<x-ikon :nama="$ikon" class="h-5 w-5" />@endif
        {{ $label }}
    </button>
</div>
