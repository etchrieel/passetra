@props([
    'data',             {{-- koleksi [label, jumlah, kini(bool), periode(opsional)] --}}
    'judul',            {{-- ringkasan untuk pembaca layar --}}
    'satuan' => '',
    'tinggi' => 'h-40',
])

@php $maks = max(1, $data->max('jumlah')); @endphp

{{-- Grafik batang tunggal; nilai selalu tertulis di atas batang. Tabel tersembunyi untuk pembaca layar. --}}
<figure>
    <div class="flex {{ $tinggi }} items-end gap-2 border-b border-garis-tegas px-1 sm:gap-5 sm:px-2" aria-hidden="true">
        @foreach ($data as $d)
            <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end" title="{{ $d['periode'] ?? $d['label'] }}: {{ $d['jumlah'] }} {{ $satuan }}">
                <span class="angka mb-1 text-[11px] font-bold text-teks sm:text-xs">{{ $d['teks'] ?? $d['jumlah'] }}</span>
                <span class="w-full max-w-14 rounded-t-md {{ $d['kini'] ? 'bg-aksi' : 'bg-[#E2626A]' }}" style="height: {{ max(2, round($d['jumlah'] / $maks * 100)) }}%"></span>
            </div>
        @endforeach
    </div>
    <div class="mt-2 flex gap-2 px-1 text-[11px] text-teks-sekunder sm:gap-5 sm:px-2 sm:text-xs" aria-hidden="true">
        @foreach ($data as $d)
            <span class="min-w-0 flex-1 truncate text-center {{ $d['kini'] ? 'font-semibold text-teks' : '' }}">{{ $d['label'] }}</span>
        @endforeach
    </div>
    <table class="sr-only">
        <caption>{{ $judul }}</caption>
        <tbody>
            @foreach ($data as $d)
                <tr><th scope="row">{{ $d['periode'] ?? $d['label'] }}</th><td>{{ $d['teks'] ?? $d['jumlah'] }} {{ $satuan }}</td></tr>
            @endforeach
        </tbody>
    </table>
</figure>
