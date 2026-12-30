@props([
    'aksi',                       {{-- URL halaman daftar --}}
    'chip' => [],                 {{-- dari App\Support\FilterAktif::chip() --}}
    'cari' => true,
    'placeholderCari' => 'Ketik kata kunci…',
    'labelCari' => 'Cari',
    'tetap' => [],                {{-- parameter yang dipertahankan, mis. ['status'] dari tab --}}
])

@php
    $jumlahAktif = count($chip) + (request()->filled('cari') ? 1 : 0);
    $dipertahankan = collect($tetap)->mapWithKeys(fn ($k) => [$k => request($k)])->filter()->all();
@endphp

{{-- Panel "Saring data": pencarian + filter berlabel + chip filter aktif. --}}
<section aria-labelledby="judul-saring" class="kartu p-4 sm:p-5">
    <div class="mb-4 flex items-center gap-2">
        <x-ikon nama="funnel" class="h-4 w-4 text-aksi" />
        <h2 id="judul-saring" class="text-sm font-bold">Saring data</h2>
        @if ($jumlahAktif > 0)
            <span class="rounded-full bg-aksi px-2 py-0.5 text-[11px] font-bold text-white">{{ $jumlahAktif }} filter aktif</span>
        @endif
    </div>

    <form method="GET" action="{{ $aksi }}" class="flex flex-wrap items-end gap-4">
        @foreach ($dipertahankan as $k => $v)
            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
        @endforeach

        @if ($cari)
            <div class="w-full sm:min-w-64 sm:flex-1">
                <label for="isian-cari" class="label">{{ $labelCari }}</label>
                <div class="relative">
                    <x-ikon nama="magnifying-glass" class="pointer-events-none absolute left-3 top-3 h-5 w-5 text-teks-redup" />
                    <input id="isian-cari" type="search" name="cari" value="{{ request('cari') }}"
                           placeholder="{{ $placeholderCari }}" class="isian pl-10 {{ request()->filled('cari') ? 'isian-aktif' : '' }}">
                </div>
            </div>
        @endif

        {{ $slot }}

        <button type="submit" class="tombol-sekunder">
            <x-ikon nama="arrow-path" class="h-4 w-4" /> Terapkan
        </button>
    </form>

    @if ($jumlahAktif > 0)
        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-garis pt-4 text-xs">
            <p class="font-semibold text-teks-sekunder" id="judul-chip">Sedang dipakai:</p>
            <ul class="flex flex-wrap gap-2" aria-labelledby="judul-chip">
                @if (request()->filled('cari'))
                    <li>
                        <a href="{{ request()->fullUrlWithQuery(['cari' => null, 'page' => null]) }}"
                           class="inline-flex min-h-8 items-center gap-1.5 rounded-full bg-aksi-lembut px-3 font-semibold text-aksi hover:bg-sorot">
                            Cari: “{{ request('cari') }}” <x-ikon nama="x-mark" class="h-3.5 w-3.5" /><span class="sr-only">— hapus filter ini</span>
                        </a>
                    </li>
                @endif
                @foreach ($chip as $c)
                    <li>
                        <a href="{{ $c['hapus'] }}"
                           class="inline-flex min-h-8 items-center gap-1.5 rounded-full bg-aksi-lembut px-3 font-semibold text-aksi hover:bg-sorot">
                            {{ $c['label'] }} <x-ikon nama="x-mark" class="h-3.5 w-3.5" /><span class="sr-only">— hapus filter ini</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <a href="{{ $aksi.($dipertahankan ? '?'.http_build_query($dipertahankan) : '') }}" class="inline-flex min-h-8 items-center gap-1 font-semibold text-teks-sekunder hover:text-aksi">
                <x-ikon nama="x-mark" class="h-3.5 w-3.5" /> Hapus semua filter
            </a>
        </div>
    @endif
</section>
