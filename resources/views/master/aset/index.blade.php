@php
    $opsiKategori = $pilihanKategori->pluck('nama', 'id')->all();
    $opsiRuangan = $pilihanRuangan->pluck('nama', 'id')->all();
    $chip = \App\Support\FilterAktif::chip(request(), [
        'kategori' => ['Kategori', $opsiKategori],
        'ruangan' => ['Ruangan', $opsiRuangan],
        'kondisi' => ['Kondisi', $pilihanKondisi],
        'asal' => ['Asal', $pilihanAsal],
    ]);
    $difilter = $chip !== [] || request()->filled('cari') || request()->filled('status') || request()->filled('jenis');
@endphp

<x-layouts.app judul="Daftar aset" deskripsi="Semua aset sekolah beserta lokasi, nilai, kondisi, dan statusnya." :remah="[['label' => 'Master data'], ['label' => 'Aset']]">
    <x-slot:aksi>
        @can('impor', \App\Models\Aset::class)
            <a href="{{ route('master.impor.form', 'aset') }}" class="tombol-sekunder"><x-ikon nama="arrow-up-tray" class="h-5 w-5" /> Impor aset lama</a>
        @endcan
        @can('create', \App\Models\Aset::class)
            <a href="{{ route('master.aset.create') }}" class="tombol-utama"><x-ikon nama="plus" class="h-5 w-5" /> Tambah aset lama</a>
        @endcan
    </x-slot:aksi>
    <x-daftar.tab :label="'Saring menurut status'" :item="\App\Support\TabStatus::buat(request(), 'status', $pilihanStatus, fn () => \App\Models\Aset::query(), fn ($q, $v) => $q->status($v))" />


    <x-daftar.filter :aksi="route('master.aset.index')" :chip="$chip" :tetap="['status']" placeholderCari="Kode, nama, merek, atau nomor seri">
        <x-daftar.pilih nama="kategori" label="Kategori" :pilihan="$opsiKategori" />
        <x-daftar.pilih nama="ruangan" label="Ruangan" :pilihan="$opsiRuangan" />
        <x-daftar.pilih nama="kondisi" label="Kondisi" :pilihan="$pilihanKondisi" />
        <x-daftar.pilih nama="asal" label="Asal" :pilihan="$pilihanAsal" />
    </x-daftar.filter>

    <x-daftar.tabel :data="$aset" satuan="aset" keterangan="Daftar aset">
        <x-slot:kepala>
            <tr>
                <th scope="col" class="px-5 py-3 font-semibold">Kode</th>
                <th scope="col" class="px-5 py-3 font-semibold">Nama</th>
                <th scope="col" class="px-5 py-3 font-semibold">Kategori</th>
                <th scope="col" class="px-5 py-3 font-semibold">Ruangan</th>
                <th scope="col" class="px-5 py-3 text-right font-semibold">Nilai perolehan</th>
                <th scope="col" class="px-5 py-3 text-right font-semibold">Nilai buku</th>
                <th scope="col" class="px-5 py-3 font-semibold">Kondisi</th>
                <th scope="col" class="px-5 py-3 font-semibold">Status</th>
            </tr>
        </x-slot:kepala>

        @foreach ($aset as $a)
            <tr>
                <td class="px-5 py-3"><a href="{{ route('master.aset.show', $a) }}" class="kode hover:text-aksi">{{ $a->kode }}</a></td>
                <td class="px-5 py-3">{{ $a->nama }}</td>
                <td class="px-5 py-3">{{ $a->kategori->nama }}</td>
                <td class="px-5 py-3">{{ $a->ruangan?->nama ?? '—' }}</td>
                <td class="px-5 py-3 text-right"><x-uang :nilai="$a->nilai_perolehan" /></td>
                <td class="px-5 py-3 text-right"><x-uang :nilai="$a->nilaiBuku()" /></td>
                <td class="px-5 py-3"><x-status :tampilan="$a->kondisi" /></td>
                <td class="px-5 py-3"><x-status :tampilan="$a->status" /></td>
            </tr>
        @endforeach

        <x-slot:kosong>
            <x-daftar.kosong judul="Belum ada aset"
                             pesan="Langkah pertama: catat aset yang sudah dimiliki sekolah sebelum sistem dipakai — satu per satu atau impor dari Excel. Aset baru dari pengadaan akan tercatat otomatis saat barang diterima."
                             :difilter="$difilter" :aturUlang="route('master.aset.index')" ikon="cube">
                @can('impor', \App\Models\Aset::class)
                    <a href="{{ route('master.impor.form', 'aset') }}" class="tombol-sekunder"><x-ikon nama="arrow-up-tray" class="h-5 w-5" /> Impor aset lama</a>
                @endcan
                @can('create', \App\Models\Aset::class)
                    <a href="{{ route('master.aset.create') }}" class="tombol-utama"><x-ikon nama="plus" class="h-5 w-5" /> Tambah aset pertama</a>
                @endcan
            </x-daftar.kosong>
        </x-slot:kosong>
    </x-daftar.tabel>
</x-layouts.app>
