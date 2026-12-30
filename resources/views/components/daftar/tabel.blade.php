@props([
    'data',                 {{-- LengthAwarePaginator --}}
    'keterangan',           {{-- caption tabel (dibaca pembaca layar) --}}
    'satuan' => 'data',     {{-- mis. "aset", "peminjaman" --}}
])

{{-- Kerangka tabel daftar bergaya prototipe: kepala kapital kecil, kaki berisi ringkasan + per halaman + penomoran. --}}
<section class="kartu overflow-hidden">
    @if ($data->total() > 0)
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <caption class="sr-only">{{ $keterangan }}</caption>
                <thead class="kepala-tabel border-b border-garis text-left">
                    {{ $kepala }}
                </thead>
                <tbody class="divide-y divide-garis">
                    {{ $slot }}
                </tbody>
            </table>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-garis px-4 py-3 text-sm text-teks-sekunder sm:px-5">
            <form method="GET" class="flex flex-wrap items-center gap-2 sm:gap-3">
                <p>Menampilkan <span class="font-semibold text-teks">{{ $data->firstItem() }}–{{ $data->lastItem() }}</span>
                    dari <span class="font-semibold text-teks">{{ number_format($data->total(), 0, ',', '.') }}</span> {{ $satuan }}</p>
                @foreach (request()->except(['per_halaman', 'page']) as $k => $v)
                    @if (is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
                @endforeach
                <div class="flex items-center gap-2 sm:ml-2">
                    <label for="per-halaman">Per halaman</label>
                    <select id="per-halaman" name="per_halaman" class="isian w-20" onchange="this.form.requestSubmit()">
                        @foreach (config('passetra.pilihan_per_halaman') as $n)
                            <option value="{{ $n }}" @selected($data->perPage() === $n)>{{ $n }}</option>
                        @endforeach
                    </select>
                </div>
                <noscript><button type="submit" class="tombol-sekunder">Terapkan</button></noscript>
            </form>
            {{ $data->onEachSide(1)->links() }}
        </div>
    @else
        {{ $kosong }}
    @endif
</section>
