@props([
    'bagian',           {{-- koleksi [label, jumlah, warna, persen] --}}
    'tengah',           {{-- teks besar di tengah, mis. "76,3%" --}}
    'bawahTengah' => '',
    'judul',            {{-- ringkasan untuk pembaca layar --}}
])

@php
    $total = max(1, $bagian->sum('jumlah'));
    $r = 15.915;          // keliling ≈ 100 agar dasharray = persen
    $celah = $bagian->where('jumlah', '>', 0)->count() > 1 ? 0.8 : 0;
    $offset = 25;         // mulai dari jam 12
@endphp

{{-- Donat SVG ringan; nilai lengkap tersedia sebagai daftar legenda (bukan warna saja). --}}
<figure class="flex flex-col items-center">
    <svg viewBox="0 0 42 42" class="h-44 w-44" role="img" aria-label="{{ $judul }}">
        <circle cx="21" cy="21" r="{{ $r }}" fill="none" stroke="#F0F1F3" stroke-width="5.5"></circle>
        @foreach ($bagian as $b)
            @continue($b['jumlah'] <= 0)
            @php $panjang = max(0.01, $b['jumlah'] / $total * 100 - $celah); @endphp
            <circle cx="21" cy="21" r="{{ $r }}" fill="none" stroke="{{ $b['warna'] }}" stroke-width="5.5"
                    stroke-dasharray="{{ round($panjang, 3) }} {{ round(100 - $panjang, 3) }}" stroke-dashoffset="{{ round($offset, 3) }}">
                <title>{{ $b['label'] }}: {{ $b['jumlah'] }} ({{ str_replace('.', ',', $b['persen']) }}%)</title>
            </circle>
            @php $offset -= $b['jumlah'] / $total * 100; @endphp
        @endforeach
        <text x="21" y="21" text-anchor="middle" class="fill-teks" style="font-size: 6.4px; font-weight: 700;">{{ $tengah }}</text>
        <text x="21" y="26.5" text-anchor="middle" class="fill-teks-redup" style="font-size: 2.8px;">{{ $bawahTengah }}</text>
    </svg>
</figure>
