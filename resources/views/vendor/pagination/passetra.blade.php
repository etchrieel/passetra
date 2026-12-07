@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Penomoran halaman">
        <ul class="flex flex-wrap items-center gap-1">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-garis-tegas opacity-50" aria-disabled="true">
                        <x-ikon nama="chevron-left" class="h-4 w-4" /><span class="sr-only">Sebelumnya</span>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-garis-tegas bg-permukaan hover:bg-latar">
                        <x-ikon nama="chevron-left" class="h-4 w-4" /><span class="sr-only">Sebelumnya</span>
                    </a>
                @endif
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="inline-flex h-11 w-8 items-center justify-center text-teks-redup" aria-hidden="true">…</span></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="angka inline-flex h-11 min-w-11 items-center justify-center rounded-lg bg-aksi px-2 font-semibold text-white">
                                    <span class="sr-only">Halaman </span>{{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" class="angka inline-flex h-11 min-w-11 items-center justify-center rounded-lg px-2 text-teks hover:bg-latar"
                                   aria-label="Halaman {{ $page }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-garis-tegas bg-permukaan hover:bg-latar">
                        <x-ikon nama="chevron-right" class="h-4 w-4" /><span class="sr-only">Berikutnya</span>
                    </a>
                @else
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-garis-tegas opacity-50" aria-disabled="true">
                        <x-ikon nama="chevron-right" class="h-4 w-4" /><span class="sr-only">Berikutnya</span>
                    </span>
                @endif
            </li>
        </ul>
    </nav>
@endif
