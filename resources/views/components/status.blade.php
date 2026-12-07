@props([
    'tampilan',   {{-- array {label, ikon, nada} atau enum yang punya ->tampilan() --}}
])

@php
    $t = is_array($tampilan) ? $tampilan : $tampilan->tampilan();
    $kelas = match ($t['nada']) {
        'berhasil' => 'bg-berhasil-latar text-berhasil',
        'peringatan' => 'bg-peringatan-latar text-peringatan',
        'bahaya' => 'bg-bahaya-latar text-bahaya',
        'informasi' => 'bg-informasi-latar text-informasi',
        default => 'bg-netral-latar text-netral',
    };
@endphp

{{-- Status selalu teks + ikon, tidak pernah warna saja. --}}
<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-semibold {$kelas}"]) }}>
    <x-ikon :nama="$t['ikon']" class="h-3.5 w-3.5" />
    {{ $t['label'] }}
</span>
