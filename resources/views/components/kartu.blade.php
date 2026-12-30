@props(['judul' => null, 'keterangan' => null, 'ikon' => null])

<section {{ $attributes->merge(['class' => 'kartu']) }}>
    @if ($judul || isset($aksi))
        <div class="flex flex-wrap items-start justify-between gap-3 px-4 pb-3 pt-4 sm:px-5 sm:pt-5">
            <div class="flex min-w-0 items-start gap-3">
                @if ($ikon)
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-aksi-lembut text-aksi"><x-ikon :nama="$ikon" class="h-5 w-5" /></span>
                @endif
                <div class="min-w-0">
                    @if ($judul)<h2 class="text-base font-bold">{{ $judul }}</h2>@endif
                    @if ($keterangan)<p class="mt-0.5 text-xs text-teks-redup">{{ $keterangan }}</p>@endif
                </div>
            </div>
            @isset($aksi)<div class="flex flex-wrap items-center gap-2">{{ $aksi }}</div>@endisset
        </div>
    @endif
    <div class="{{ $judul || isset($aksi) ? 'px-4 pb-4 sm:px-5 sm:pb-5' : 'p-4 sm:p-5' }}">{{ $slot }}</div>
</section>
