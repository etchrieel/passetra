@php
    $opsiSumberDana = $pilihanSumberDana->pluck('nama', 'id')->all();
    $chip = \App\Support\FilterAktif::chip(request(), [
        'sumber_dana' => ['Sumber dana', $opsiSumberDana],
    ], $periode);
    $difilter = $chip !== [] || request()->filled('cari') || request()->filled('status') || request()->filled('jenis');
@endphp

<x-layouts.app judul="Pengadaan" deskripsi="Pengajuan dari unit kerja dicatat Sarpras, disetujui Kepala Sekolah, lalu dijurnal otomatis saat dibayar." :remah="[['label' => 'Transaksi'], ['label' => 'Pengadaan']]">
    <x-slot:aksi>
        @can('create', \App\Models\Pengadaan::class)
            <a href="{{ route('transaksi.pengadaan.create') }}" class="tombol-utama"><x-ikon nama="plus" class="h-5 w-5" /> Catat pengadaan</a>
        @endcan
    </x-slot:aksi>
    <x-daftar.tab :label="'Saring menurut status'" :item="\App\Support\TabStatus::buat(request(), 'status', $pilihanStatus, fn () => \App\Models\Pengadaan::query(), fn ($q, $v) => $q->status($v))" />


    <x-daftar.filter :aksi="route('transaksi.pengadaan.index')" :chip="$chip" :tetap="['status']" placeholderCari="Nomor, unit pemohon, keperluan, penyedia">
        <x-daftar.pilih nama="sumber_dana" label="Sumber dana" :pilihan="$opsiSumberDana" />
        <x-daftar.periode :periode="$periode" />
    </x-daftar.filter>

    <x-daftar.tabel :data="$pengadaan" satuan="pengadaan" keterangan="Daftar pengadaan">
        <x-slot:kepala>
            <tr>
                <th scope="col" class="px-5 py-3 font-semibold">Nomor</th>
                <th scope="col" class="px-5 py-3 font-semibold">Tanggal</th>
                <th scope="col" class="px-5 py-3 font-semibold">Unit pemohon</th>
                <th scope="col" class="px-5 py-3 font-semibold">Sumber dana</th>
                <th scope="col" class="px-5 py-3 text-right font-semibold">Baris</th>
                <th scope="col" class="px-5 py-3 text-right font-semibold">Total</th>
                <th scope="col" class="px-5 py-3 font-semibold">Status</th>
                <th scope="col" class="px-5 py-3 text-right font-semibold">Aksi</th>
            </tr>
        </x-slot:kepala>

        @foreach ($pengadaan as $p)
            <tr>
                <td class="px-5 py-3 font-semibold"><a href="{{ route('transaksi.pengadaan.show', $p) }}" class="tautan">{{ $p->nomor }}</a></td>
                <td class="whitespace-nowrap px-5 py-3">{{ $p->tanggal->format('d-m-Y') }}</td>
                <td class="px-5 py-3">{{ $p->unit_pemohon }}</td>
                <td class="px-5 py-3">{{ $p->sumberDana->nama }}</td>
                <td class="px-5 py-3 text-right angka">{{ $p->detail_count }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-right"><x-uang :nilai="$p->total" /></td>
                <td class="px-5 py-3"><x-status :tampilan="$p->status" /></td>
                <td class="px-5 py-3">
                    <div class="flex justify-end gap-1">
                        <a href="{{ route('transaksi.pengadaan.show', $p) }}" class="tombol-teks text-teks-sekunder">
                            <x-ikon nama="eye" class="h-4 w-4" /> Lihat<span class="sr-only"> {{ $p->nomor }}</span>
                        </a>
                        @can('delete', $p)
                            <x-tombol-konfirmasi :aksi="route('transaksi.pengadaan.destroy', $p)" metode="DELETE" varian="teks" ikon="trash" label="Hapus"
                                                 :pesan="$p->status === \App\Enums\StatusPengadaan::Draf ? 'Hapus draf pengadaan '.$p->nomor.'?' : 'Hapus pengajuan pengadaan '.$p->nomor.'? Pengadaan ini belum dikonfirmasi Kepala Sekolah.'" />
                        @endcan
                    </div>
                </td>
            </tr>
        @endforeach

        <x-slot:kosong>
            <x-daftar.kosong judul="Belum ada pengadaan"
                             pesan="Langkah pertama: catat pengajuan pengadaan dari unit kerja. Pastikan kategori aset dan sumber dana (beserta saldonya) sudah diisi di Master data."
                             :difilter="$difilter" :aturUlang="route('transaksi.pengadaan.index')" ikon="shopping-cart">
                @can('create', \App\Models\Pengadaan::class)
                    <a href="{{ route('transaksi.pengadaan.create') }}" class="tombol-utama"><x-ikon nama="plus" class="h-5 w-5" /> Catat pengadaan pertama</a>
                @endcan
            </x-daftar.kosong>
        </x-slot:kosong>
    </x-daftar.tabel>
</x-layouts.app>
