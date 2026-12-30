@props([
    'aksi',
    'periode',
    'chip' => [],
])

{{-- Panel "Filter laporan" (prototipe S3): rentang tanggal + pilih cepat (segmen) + filter tambahan (slot). --}}
<section aria-labelledby="judul-filter-laporan" class="kartu p-4 sm:p-5">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <h2 id="judul-filter-laporan" class="flex items-center gap-2 text-sm font-bold"><x-ikon nama="funnel" class="h-4 w-4 text-aksi" /> Filter laporan</h2>
        <p class="text-xs text-teks-sekunder">Menampilkan: <strong class="text-teks">{{ $periode->label() }}</strong></p>
    </div>
    <form method="GET" action="{{ $aksi }}" class="flex flex-wrap items-end gap-4">
        <div class="w-full sm:w-auto">
            <span class="label" id="label-periode">Periode</span>
            <div class="flex flex-wrap items-center gap-2 sm:flex-nowrap" role="group" aria-labelledby="label-periode">
                <label for="isian-dari" class="sr-only">Dari tanggal</label>
                <input id="isian-dari" type="date" name="dari" value="{{ $periode->dari }}" class="isian isian-aktif min-w-0 flex-1 sm:w-40 sm:flex-none">
                <span class="text-xs text-teks-sekunder" aria-hidden="true">s.d.</span>
                <label for="isian-sampai" class="sr-only">Sampai tanggal</label>
                <input id="isian-sampai" type="date" name="sampai" value="{{ $periode->sampai }}" class="isian isian-aktif min-w-0 flex-1 sm:w-40 sm:flex-none">
            </div>
        </div>
        <fieldset class="w-full sm:w-auto">
            <legend class="label">Pilih cepat</legend>
            <div class="flex flex-wrap gap-0.5 rounded-lg border border-garis-tegas bg-latar-tabel p-0.5">
                @foreach (\App\Support\FilterPeriode::PILIHAN_LAPORAN as $kunci)
                    <a href="{{ request()->fullUrlWithQuery(['periode_cepat' => $kunci, 'dari' => null, 'sampai' => null, 'format' => null]) }}"
                       @if ($periode->cepat === $kunci) aria-current="true" @endif
                       class="inline-flex min-h-10 items-center rounded-md px-3 text-xs {{ $periode->cepat === $kunci ? 'bg-permukaan font-semibold text-aksi shadow-sm' : 'text-teks-sekunder hover:text-teks' }}">
                        {{ \App\Support\FilterPeriode::PILIHAN_CEPAT[$kunci] }}
                    </a>
                @endforeach
            </div>
        </fieldset>
        {{ $slot }}
        <button type="submit" class="tombol-bahaya"><x-ikon nama="arrow-path" class="h-4 w-4" /> Terapkan</button>
    </form>

    @if ($chip !== [])
        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-garis pt-4 text-xs">
            <span class="font-semibold text-teks-sekunder">Sedang dipakai:</span>
            @foreach ($chip as $c)
                <a href="{{ $c['hapus'] }}" class="inline-flex min-h-8 items-center gap-1.5 rounded-full bg-aksi-lembut px-3 font-semibold text-aksi hover:bg-sorot">
                    {{ $c['label'] }} <x-ikon nama="x-mark" class="h-3.5 w-3.5" /><span class="sr-only">— hapus filter ini</span>
                </a>
            @endforeach
        </div>
    @endif
</section>
