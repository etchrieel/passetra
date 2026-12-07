@php
    $chip = \App\Support\FilterAktif::chip(request(), [
        'aktif' => ['Status', ['1' => 'Aktif', '0' => 'Nonaktif']],
        'akun' => ['Akun bank', ['belum' => 'Belum diatur']],
    ]);
    $difilter = $chip !== [] || request()->filled('cari');
@endphp

<x-layouts.app judul="Sumber dana" :remah="[['label' => 'Master data'], ['label' => 'Sumber dana']]">
    <x-slot:aksi>
        @can('create', \App\Models\SumberDana::class)
            <a href="{{ route('master.sumber-dana.create') }}" class="tombol-utama"><x-ikon nama="plus" class="h-5 w-5" /> Tambah sumber dana</a>
        @endcan
    </x-slot:aksi>

    <x-daftar.filter :aksi="route('master.sumber-dana.index')" :chip="$chip" placeholderCari="Kode atau nama sumber dana">
        <x-daftar.pilih nama="aktif" label="Status" :pilihan="['1' => 'Aktif', '0' => 'Nonaktif']" />
        <x-daftar.pilih nama="akun" label="Akun bank" :pilihan="['belum' => 'Belum diatur']" />
    </x-daftar.filter>

    <x-daftar.tabel :data="$sumberDana" keterangan="Daftar sumber dana">
        <x-slot:kepala>
            <tr>
                <th scope="col" class="px-5 py-3 font-semibold">Kode</th>
                <th scope="col" class="px-5 py-3 font-semibold">Nama</th>
                <th scope="col" class="px-5 py-3 font-semibold">Akun bank/kas</th>
                <th scope="col" class="px-5 py-3 text-right font-semibold">Saldo</th>
                <th scope="col" class="px-5 py-3 font-semibold">Status</th>
                <th scope="col" class="px-5 py-3"><span class="sr-only">Aksi</span></th>
            </tr>
        </x-slot:kepala>

        @foreach ($sumberDana as $s)
            <tr>
                <td class="px-5 py-3 font-semibold">{{ $s->kode }}</td>
                <td class="px-5 py-3">{{ $s->nama }}</td>
                <td class="px-5 py-3">
                    @if ($s->akunBank)
                        {{ $s->akunBank->label }}
                    @else
                        <x-status :tampilan="['label' => 'Belum diatur', 'ikon' => 'exclamation-triangle', 'nada' => 'peringatan']" />
                    @endif
                </td>
                <td class="px-5 py-3 text-right"><x-uang :nilai="$s->saldo" /></td>
                <td class="px-5 py-3">
                    <x-status :tampilan="$s->aktif ? ['label' => 'Aktif', 'ikon' => 'check-circle', 'nada' => 'berhasil'] : ['label' => 'Nonaktif', 'ikon' => 'minus-circle', 'nada' => 'netral']" />
                </td>
                <td class="px-5 py-3">
                    <div class="flex justify-end gap-1">
                        @can('update', $s)
                            <a href="{{ route('master.sumber-dana.edit', $s) }}" class="tombol-teks">Ubah<span class="sr-only"> {{ $s->nama }}</span></a>
                        @endcan
                        @can('delete', $s)
                            <x-tombol-konfirmasi :aksi="route('master.sumber-dana.destroy', $s)" metode="DELETE" varian="teks" label="Hapus"
                                                 :pesan="'Hapus sumber dana '.$s->nama.'?'" />
                        @endcan
                    </div>
                </td>
            </tr>
        @endforeach

        <x-slot:kosong>
            <x-daftar.kosong judul="Belum ada sumber dana"
                             pesan="Langkah pertama: tambahkan sumber dana (mis. BOS, yayasan) beserta akun bank/kas dan saldonya. Pengadaan ditolak bila saldo kurang dari total."
                             :difilter="$difilter" :aturUlang="route('master.sumber-dana.index')" ikon="banknotes">
                @can('create', \App\Models\SumberDana::class)
                    <a href="{{ route('master.sumber-dana.create') }}" class="tombol-utama"><x-ikon nama="plus" class="h-5 w-5" /> Tambah sumber dana pertama</a>
                @endcan
            </x-daftar.kosong>
        </x-slot:kosong>
    </x-daftar.tabel>
</x-layouts.app>
