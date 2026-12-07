@php
    $chip = \App\Support\FilterAktif::chip(request(), [
        'jenis' => ['Jenis', $pilihanJenis],
        'status' => ['Status', $pilihanStatus],
    ], $periode);
    $difilter = $chip !== [] || request()->filled('cari');
@endphp

<x-layouts.app judul="Daftar jurnal" :remah="[['label' => 'Laporan'], ['label' => 'Daftar jurnal']]">
    <x-slot:aksi>
        @if ($jumlahDraf > 0)
            @can('perbaruiDraf', \App\Models\Jurnal::class)
                <x-tombol-konfirmasi :aksi="route('jurnal.posting-draf')" varian="sekunder" ikon="arrow-path" :label="'Posting ulang '.$jumlahDraf.' draf'"
                                     pesan="Susun ulang semua jurnal Draf dari akun terbaru dan posting yang sudah lengkap?" />
            @endcan
        @endif
    </x-slot:aksi>

    @if ($jumlahDraf > 0)
        <p role="status" class="flex gap-2 rounded-md bg-peringatan-latar px-4 py-3 text-sm text-peringatan">
            <x-ikon nama="exclamation-triangle" class="h-5 w-5 shrink-0" />
            <span>Ada {{ $jumlahDraf }} jurnal Draf yang belum masuk laporan karena akunnya belum diatur.
            <a href="{{ route('jurnal.index', ['status' => 'draf']) }}" class="font-semibold underline">Tampilkan</a>.</span>
        </p>
    @endif

    <x-daftar.filter :aksi="route('jurnal.index')" :chip="$chip" placeholderCari="Nomor jurnal, nomor transaksi, keterangan">
        <x-daftar.pilih nama="jenis" label="Jenis" :pilihan="$pilihanJenis" />
        <x-daftar.pilih nama="status" label="Status" :pilihan="$pilihanStatus" />
        <x-daftar.periode :periode="$periode" />
    </x-daftar.filter>

    <x-daftar.tabel :data="$jurnal" keterangan="Daftar jurnal otomatis">
        <x-slot:kepala>
            <tr>
                <th scope="col" class="px-5 py-3 font-semibold">Nomor</th>
                <th scope="col" class="px-5 py-3 font-semibold">Tanggal</th>
                <th scope="col" class="px-5 py-3 font-semibold">Jenis</th>
                <th scope="col" class="px-5 py-3 font-semibold">Transaksi sumber</th>
                <th scope="col" class="px-5 py-3 font-semibold">Keterangan</th>
                <th scope="col" class="px-5 py-3 text-right font-semibold">Jumlah</th>
                <th scope="col" class="px-5 py-3 font-semibold">Status</th>
            </tr>
        </x-slot:kepala>

        @foreach ($jurnal as $j)
            <tr>
                <td class="px-5 py-3 font-semibold"><a href="{{ route('jurnal.show', $j) }}" class="tautan">{{ $j->nomor }}</a></td>
                <td class="px-5 py-3">{{ $j->tanggal->format('d-m-Y') }}</td>
                <td class="px-5 py-3"><x-status :tampilan="['label' => $j->jenis->label(), 'ikon' => $j->jenis->ikon(), 'nada' => 'netral']" /></td>
                <td class="px-5 py-3">{{ $j->nomor_sumber ?? '—' }}</td>
                <td class="px-5 py-3">{{ $j->keterangan }}</td>
                <td class="px-5 py-3 text-right"><x-uang :nilai="$j->total_debit" /></td>
                <td class="px-5 py-3"><x-status :tampilan="$j->status" /></td>
            </tr>
        @endforeach

        <x-slot:kosong>
            <x-daftar.kosong judul="Belum ada jurnal"
                             pesan="Jurnal tidak diinput manual. Jurnal terbentuk otomatis saat pengadaan dibayar, perbaikan berbiaya diselesaikan, penyusutan dijalankan, atau penghapusan disetujui."
                             :difilter="$difilter" :aturUlang="route('jurnal.index')" ikon="book-open" />
        </x-slot:kosong>
    </x-daftar.tabel>
</x-layouts.app>
