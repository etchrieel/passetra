@php
    $chip = \App\Support\FilterAktif::chip(request(), [
        'aktif' => ['Status', ['1' => 'Aktif', '0' => 'Nonaktif']],
        'akun' => ['Akun jurnal', ['belum_lengkap' => 'Belum lengkap']],
    ]);
    $difilter = $chip !== [] || request()->filled('cari');
@endphp

<x-layouts.app judul="Kategori aset" :remah="[['label' => 'Master data'], ['label' => 'Kategori aset']]">
    <x-slot:aksi>
        @can('create', \App\Models\KategoriAset::class)
            <a href="{{ route('master.kategori-aset.create') }}" class="tombol-utama"><x-ikon nama="plus" class="h-5 w-5" /> Tambah kategori</a>
        @endcan
    </x-slot:aksi>

    <x-daftar.filter :aksi="route('master.kategori-aset.index')" :chip="$chip" placeholderCari="Kode atau nama kategori">
        <x-daftar.pilih nama="aktif" label="Status" :pilihan="['1' => 'Aktif', '0' => 'Nonaktif']" />
        <x-daftar.pilih nama="akun" label="Akun jurnal" :pilihan="['belum_lengkap' => 'Belum lengkap']" />
    </x-daftar.filter>

    <x-daftar.tabel :data="$kategori" keterangan="Daftar kategori aset">
        <x-slot:kepala>
            <tr>
                <th scope="col" class="px-5 py-3 font-semibold">Kode</th>
                <th scope="col" class="px-5 py-3 font-semibold">Nama</th>
                <th scope="col" class="px-5 py-3 font-semibold">Umur ekonomis</th>
                <th scope="col" class="px-5 py-3 font-semibold">Akun jurnal</th>
                <th scope="col" class="px-5 py-3 text-right font-semibold">Jumlah aset</th>
                <th scope="col" class="px-5 py-3 font-semibold">Status</th>
                <th scope="col" class="px-5 py-3"><span class="sr-only">Aksi</span></th>
            </tr>
        </x-slot:kepala>

        @foreach ($kategori as $k)
            @php $kurang = $k->akunBelumDiatur(array_keys(\App\Models\KategoriAset::KOLOM_AKUN)); @endphp
            <tr>
                <td class="px-5 py-3 font-semibold">{{ $k->kode }}</td>
                <td class="px-5 py-3">{{ $k->nama }}</td>
                <td class="px-5 py-3">
                    @if (! $k->disusutkan)
                        Tidak disusutkan
                    @elseif ($k->umur_ekonomis_bulan)
                        {{ $k->umur_ekonomis_bulan }} bulan ({{ str_replace('.', ',', $k->umurEkonomisTahun()) }} tahun)
                    @else
                        —
                    @endif
                </td>
                <td class="px-5 py-3">
                    @if ($kurang === [])
                        <x-status :tampilan="['label' => 'Lengkap', 'ikon' => 'check-circle', 'nada' => 'berhasil']" />
                    @else
                        <x-status :tampilan="['label' => count($kurang).' belum diatur', 'ikon' => 'exclamation-triangle', 'nada' => 'peringatan']"
                                  title="{{ implode(', ', $kurang) }}" />
                        <p class="mt-1 text-xs text-teks-sekunder">{{ implode(', ', $kurang) }}</p>
                    @endif
                </td>
                <td class="px-5 py-3 text-right angka">
                    <a href="{{ route('master.aset.index', ['kategori' => $k->id]) }}" class="tautan">{{ $k->aset_count }}</a>
                </td>
                <td class="px-5 py-3">
                    <x-status :tampilan="$k->aktif ? ['label' => 'Aktif', 'ikon' => 'check-circle', 'nada' => 'berhasil'] : ['label' => 'Nonaktif', 'ikon' => 'minus-circle', 'nada' => 'netral']" />
                </td>
                <td class="px-5 py-3">
                    <div class="flex justify-end gap-1">
                        @can('update', $k)
                            <a href="{{ route('master.kategori-aset.edit', $k) }}" class="tombol-teks">Ubah<span class="sr-only"> {{ $k->nama }}</span></a>
                        @endcan
                        @can('delete', $k)
                            <x-tombol-konfirmasi :aksi="route('master.kategori-aset.destroy', $k)" metode="DELETE" varian="teks" label="Hapus"
                                                 :pesan="'Hapus kategori '.$k->nama.'?'" />
                        @endcan
                    </div>
                </td>
            </tr>
        @endforeach

        <x-slot:kosong>
            <x-daftar.kosong judul="Belum ada kategori aset"
                             pesan="Langkah pertama: buat kategori (mis. Elektronik, Mebel) dengan umur ekonomis dan akun jurnalnya. Pastikan Akun (COA) sudah diisi lebih dulu."
                             :difilter="$difilter" :aturUlang="route('master.kategori-aset.index')" ikon="tag">
                @can('create', \App\Models\KategoriAset::class)
                    <a href="{{ route('master.kategori-aset.create') }}" class="tombol-utama"><x-ikon nama="plus" class="h-5 w-5" /> Tambah kategori pertama</a>
                @endcan
            </x-daftar.kosong>
        </x-slot:kosong>
    </x-daftar.tabel>
</x-layouts.app>
