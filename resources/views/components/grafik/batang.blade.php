@props([
    'data',             {{-- koleksi [label, jumlah, kini(bool), periode(opsional)] --}}
    'judul',            {{-- ringkasan untuk pembaca layar --}}
    'satuan' => '',
    'tinggi' => 'h-40',
])

@php $maks = max(1, $data->max('jumlah')); @endphp

{{-- Grafik batang tunggal; nilai selalu tertulis di atas batang. Tabel tersembunyi untuk pembaca layar. --}}
<figure>
    <div class="flex {{ $tinggi }} items-end gap-5 border-b border-garis-tegas px-2" aria-hidden="true">
        @foreach ($data as $d)
            <div class="flex h-full flex-1 flex-col items-center justify-end" title="{{ $d['periode'] ?? $d['label'] }}: {{ $d['jumlah'] }} {{ $satuan }}">
                <span class="angka mb-1 text-xs font-bold text-teks">{{ $d['teks'] ?? $d['jumlah'] }}</span>
                <span class="w-full max-w-14 rounded-t-md {{ $d['kini'] ? 'bg-aksi' : 'bg-[#E2626A]' }}" style="height: {{ max(2, round($d['jumlah'] / $maks * 100)) }}%"></span>
            </div>
        @endforeach
    </div>
    <div class="mt-2 flex gap-5 px-2 text-xs text-teks-sekunder" aria-hidden="true">
        @foreach ($data as $d)
            <span class="flex-1 text-center {{ $d['kini'] ? 'font-semibold text-teks' : '' }}">{{ $d['label'] }}</span>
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
