@php
    $chip = \App\Support\FilterAktif::chip(request(), [
        'jurnal' => ['Jurnal', ['draf' => 'Masih Draf']],
    ], $periode);
    $difilter = $chip !== [] || request()->filled('cari') || request()->filled('status') || request()->filled('jenis');
@endphp

<x-layouts.app judul="Perbaikan" deskripsi="Biaya perbaikan dicatat ke jurnal secara otomatis saat perbaikan diselesaikan." :remah="[['label' => 'Transaksi'], ['label' => 'Perbaikan']]">
    <x-slot:aksi>
        @can('create', \App\Models\Perbaikan::class)
            <a href="{{ route('transaksi.perbaikan.create') }}" class="tombol-utama"><x-ikon nama="plus" class="h-5 w-5" /> Laporkan kerusakan</a>
        @endcan
    </x-slot:aksi>
    <x-daftar.tab :label="'Saring menurut status'" :item="\App\Support\TabStatus::buat(request(), 'status', $pilihanStatus, fn () => \App\Models\Perbaikan::query(), fn ($q, $v) => $q->status($v))" />


    <x-daftar.filter :aksi="route('transaksi.perbaikan.index')" :chip="$chip" :tetap="['status']" placeholderCari="Nomor, keluhan, teknisi, atau pelapor">
        <x-daftar.pilih nama="jurnal" label="Jurnal" :pilihan="['draf' => 'Masih Draf']" />
        <x-daftar.periode :periode="$periode" />
    </x-daftar.filter>

    <x-daftar.tabel :data="$perbaikan" satuan="perbaikan" keterangan="Daftar perbaikan">
        <x-slot:kepala>
            <tr>
                <th scope="col" class="px-5 py-3 font-semibold">Nomor</th>
                <th scope="col" class="px-5 py-3 font-semibold">Aset</th>
                <th scope="col" class="px-5 py-3 font-semibold">Tanggal lapor</th>
                <th scope="col" class="px-5 py-3 font-semibold">Teknisi / bengkel</th>
                <th scope="col" class="px-5 py-3 text-right font-semibold">Biaya</th>
                <th scope="col" class="px-5 py-3 font-semibold">Status</th>
                <th scope="col" class="px-5 py-3 font-semibold">Jurnal</th>
            </tr>
        </x-slot:kepala>

        @foreach ($perbaikan as $p)
            <tr>
                <td class="px-5 py-3 font-semibold"><a href="{{ route('transaksi.perbaikan.show', $p) }}" class="tautan">{{ $p->nomor }}</a></td>
                <td class="px-5 py-3">{{ $p->aset->kode }} – {{ $p->aset->nama }}</td>
                <td class="px-5 py-3">{{ $p->tanggal_lapor->format('d-m-Y') }}</td>
                <td class="px-5 py-3">{{ $p->nama_teknisi ?: '—' }}</td>
                <td class="px-5 py-3 text-right"><x-uang :nilai="$p->biaya" /></td>
                <td class="px-5 py-3"><x-status :tampilan="$p->status" /></td>
                <td class="px-5 py-3">
                    @if ($p->jurnal)
                        <x-status :tampilan="$p->jurnal->status" />
                    @else
                        <span class="text-teks-redup">—</span>
                    @endif
                </td>
            </tr>
        @endforeach

        <x-slot:kosong>
            <x-daftar.kosong judul="Belum ada perbaikan"
                             pesan="Langkah pertama: laporkan kerusakan aset. Setelah dikirim ke teknisi dan selesai, biaya perbaikan lebih dari 0 akan membentuk jurnal otomatis."
                             :difilter="$difilter" :aturUlang="route('transaksi.perbaikan.index')" ikon="wrench-screwdriver">
                @can('create', \App\Models\Perbaikan::class)
                    <a href="{{ route('transaksi.perbaikan.create') }}" class="tombol-utama"><x-ikon nama="plus" class="h-5 w-5" /> Laporkan kerusakan pertama</a>
                @endcan
            </x-daftar.kosong>
        </x-slot:kosong>
    </x-daftar.tabel>
</x-layouts.app>
