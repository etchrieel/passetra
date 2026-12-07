@php
    $opsiGedung = $pilihanGedung->mapWithKeys(fn ($g) => [$g => $g])->all();
    $chip = \App\Support\FilterAktif::chip(request(), [
        'gedung' => ['Gedung'],
        'aktif' => ['Status', ['1' => 'Aktif', '0' => 'Nonaktif']],
    ]);
    $difilter = $chip !== [] || request()->filled('cari');
@endphp

<x-layouts.app judul="Ruangan" :remah="[['label' => 'Master data'], ['label' => 'Ruangan']]">
    <x-slot:aksi>
        @can('create', \App\Models\Ruangan::class)
            <a href="{{ route('master.ruangan.create') }}" class="tombol-utama"><x-ikon nama="plus" class="h-5 w-5" /> Tambah ruangan</a>
        @endcan
    </x-slot:aksi>

    <x-daftar.filter :aksi="route('master.ruangan.index')" :chip="$chip" placeholderCari="Kode, nama, atau gedung">
        <x-daftar.pilih nama="gedung" label="Gedung" :pilihan="$opsiGedung" />
        <x-daftar.pilih nama="aktif" label="Status" :pilihan="['1' => 'Aktif', '0' => 'Nonaktif']" />
    </x-daftar.filter>

    <x-daftar.tabel :data="$ruangan" keterangan="Daftar ruangan">
        <x-slot:kepala>
            <tr>
                <th scope="col" class="px-5 py-3 font-semibold">Kode</th>
                <th scope="col" class="px-5 py-3 font-semibold">Nama</th>
                <th scope="col" class="px-5 py-3 font-semibold">Gedung / lantai</th>
                <th scope="col" class="px-5 py-3 font-semibold">Penanggung jawab</th>
                <th scope="col" class="px-5 py-3 text-right font-semibold">Jumlah aset</th>
                <th scope="col" class="px-5 py-3 font-semibold">Status</th>
                <th scope="col" class="px-5 py-3"><span class="sr-only">Aksi</span></th>
            </tr>
        </x-slot:kepala>

        @foreach ($ruangan as $r)
            <tr>
                <td class="px-5 py-3 font-semibold">{{ $r->kode }}</td>
                <td class="px-5 py-3">{{ $r->nama }}</td>
                <td class="px-5 py-3">{{ collect([$r->gedung, $r->lantai ? 'Lantai '.$r->lantai : null])->filter()->implode(' · ') ?: '—' }}</td>
                <td class="px-5 py-3">{{ $r->penanggung_jawab ?: '—' }}</td>
                <td class="px-5 py-3 text-right angka">
                    <a href="{{ route('master.aset.index', ['ruangan' => $r->id]) }}" class="tautan">{{ $r->aset_count }}</a>
                </td>
                <td class="px-5 py-3">
                    <x-status :tampilan="$r->aktif ? ['label' => 'Aktif', 'ikon' => 'check-circle', 'nada' => 'berhasil'] : ['label' => 'Nonaktif', 'ikon' => 'minus-circle', 'nada' => 'netral']" />
                </td>
                <td class="px-5 py-3">
                    <div class="flex justify-end gap-1">
                        @can('update', $r)
                            <a href="{{ route('master.ruangan.edit', $r) }}" class="tombol-teks">Ubah<span class="sr-only"> {{ $r->nama }}</span></a>
                        @endcan
                        @can('delete', $r)
                            <x-tombol-konfirmasi :aksi="route('master.ruangan.destroy', $r)" metode="DELETE" varian="teks" label="Hapus"
                                                 :pesan="'Hapus ruangan '.$r->nama.'?'" />
                        @endcan
                    </div>
                </td>
            </tr>
        @endforeach

        <x-slot:kosong>
            <x-daftar.kosong judul="Belum ada ruangan"
                             pesan="Langkah pertama: daftarkan ruangan (kelas, laboratorium, kantor) agar lokasi setiap aset tercatat."
                             :difilter="$difilter" :aturUlang="route('master.ruangan.index')" ikon="building-office">
                @can('create', \App\Models\Ruangan::class)
                    <a href="{{ route('master.ruangan.create') }}" class="tombol-utama"><x-ikon nama="plus" class="h-5 w-5" /> Tambah ruangan pertama</a>
                @endcan
            </x-daftar.kosong>
        </x-slot:kosong>
    </x-daftar.tabel>
</x-layouts.app>
