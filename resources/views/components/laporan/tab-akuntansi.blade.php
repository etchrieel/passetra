{{-- Tab laporan akuntansi (prototipe S3). Filter periode dipertahankan saat berpindah tab. --}}
@php
    $simpan = request()->only(['dari', 'sampai', 'periode_cepat']);
    $tab = [
        ['Nilai aset', 'laporan.nilai-aset', 'banknotes'],
        ['Jurnal umum', 'laporan.jurnal-umum', 'book-open'],
        ['Penyusutan', 'laporan.penyusutan', 'arrow-trending-down'],
    ];
@endphp
<nav aria-label="Jenis laporan keuangan aset" class="kartu inline-flex flex-wrap gap-1 p-1.5">
    @foreach ($tab as [$label, $route, $ikon])
        @php $aktif = request()->routeIs($route); @endphp
        <a href="{{ route($route, $simpan) }}" @if ($aktif) aria-current="page" @endif
           class="inline-flex min-h-11 items-center gap-2 rounded-xl px-4 text-sm {{ $aktif ? 'bg-aksi font-semibold text-white shadow-sm' : 'text-teks-sekunder hover:bg-latar hover:text-teks' }}">
            <x-ikon :nama="$ikon" class="h-4 w-4" /> {{ $label }}
        </a>
    @endforeach
</nav>
