@props([
    'item' => [],     {{-- [['label' => 'Semua', 'jumlah' => 10, 'url' => ..., 'aktif' => true], ...] --}}
    'label' => 'Saring menurut status',
])

{{-- Tab status dengan jumlah (prototipe). Tautan biasa: dapat dibuka tanpa JavaScript. --}}
<nav aria-label="{{ $label }}" class="kartu flex flex-wrap gap-1 p-1.5">
    @foreach ($item as $t)
        <a href="{{ $t['url'] }}" @if ($t['aktif']) aria-current="page" @endif
           class="inline-flex min-h-11 items-center gap-2 rounded-xl px-3 text-sm sm:px-4 {{ $t['aktif'] ? 'bg-aksi font-semibold text-white shadow-sm' : 'text-teks-sekunder hover:bg-latar hover:text-teks' }}">
            @if (! empty($t['ikon']))<x-ikon :nama="$t['ikon']" class="h-4 w-4" />@endif
            {{ $t['label'] }}
            @isset($t['jumlah'])
                <span class="angka rounded-full px-1.5 text-xs font-semibold {{ $t['aktif'] ? 'bg-white/25 text-white' : 'bg-netral-latar text-teks-sekunder' }}">{{ $t['jumlah'] }}</span>
            @endisset
        </a>
    @endforeach
</nav>
