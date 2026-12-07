@php
    $chip = \App\Support\FilterAktif::chip(request(), [
        'tipe' => ['Tipe', $pilihanTipe],
        'aktif' => ['Status', ['1' => 'Aktif', '0' => 'Nonaktif']],
    ]);
    $difilter = $chip !== [] || request()->filled('cari');
@endphp

<x-layouts.app judul="Akun (COA)" :remah="[['label' => 'Master data'], ['label' => 'Akun (COA)']]">
    <x-slot:aksi>
        @can('create', \App\Models\Akun::class)
            <a href="{{ route('master.akun.create') }}" class="tombol-utama"><x-ikon nama="plus" class="h-5 w-5" /> Tambah akun</a>
        @endcan
    </x-slot:aksi>

    <x-daftar.filter :aksi="route('master.akun.index')" :chip="$chip" placeholderCari="Kode atau nama akun">
        <x-daftar.pilih nama="tipe" label="Tipe akun" :pilihan="$pilihanTipe" />
        <x-daftar.pilih nama="aktif" label="Status" :pilihan="['1' => 'Aktif', '0' => 'Nonaktif']" />
    </x-daftar.filter>

    <x-daftar.tabel :data="$akun" keterangan="Daftar akun (bagan akun)">
        <x-slot:kepala>
            <tr>
                <th scope="col" class="px-5 py-3 font-semibold">Kode</th>
                <th scope="col" class="px-5 py-3 font-semibold">Nama akun</th>
                <th scope="col" class="px-5 py-3 font-semibold">Tipe</th>
                <th scope="col" class="px-5 py-3 font-semibold">Saldo normal</th>
                <th scope="col" class="px-5 py-3 font-semibold">Status</th>
                <th scope="col" class="px-5 py-3 font-semibold"><span class="sr-only">Aksi</span></th>
            </tr>
        </x-slot:kepala>

        @foreach ($akun as $a)
            <tr>
                <td class="px-5 py-3 font-semibold angka">{{ $a->kode }}</td>
                <td class="px-5 py-3">{{ $a->nama }}</td>
                <td class="px-5 py-3">{{ $a->tipe->label() }}</td>
                <td class="px-5 py-3">{{ $a->saldo_normal->label() }}</td>
                <td class="px-5 py-3">
                    <x-status :tampilan="$a->aktif ? ['label' => 'Aktif', 'ikon' => 'check-circle', 'nada' => 'berhasil'] : ['label' => 'Nonaktif', 'ikon' => 'minus-circle', 'nada' => 'netral']" />
                </td>
                <td class="px-5 py-3 text-right">
                    <div class="flex justify-end gap-1">
                        @can('update', $a)
                            <a href="{{ route('master.akun.edit', $a) }}" class="tombol-teks">Ubah<span class="sr-only"> akun {{ $a->kode }}</span></a>
                        @endcan
                        @can('delete', $a)
                            <x-tombol-konfirmasi :aksi="route('master.akun.destroy', $a)" metode="DELETE" varian="teks" label="Hapus"
                                                 :pesan="'Hapus akun '.$a->kode.' – '.$a->nama.'? Tindakan ini tidak dapat dibatalkan.'" />
                        @endcan
                    </div>
                </td>
            </tr>
        @endforeach

        <x-slot:kosong>
            <x-daftar.kosong judul="Belum ada akun"
                             pesan="Langkah pertama: tambahkan akun yang dipakai jurnal otomatis — akun aset tetap, akumulasi penyusutan, beban penyusutan, beban pemeliharaan & perbaikan, kerugian penghapusan, serta bank/kas."
                             :difilter="$difilter" :aturUlang="route('master.akun.index')" ikon="book-open">
                @can('create', \App\Models\Akun::class)
                    <a href="{{ route('master.akun.create') }}" class="tombol-utama"><x-ikon nama="plus" class="h-5 w-5" /> Tambah akun pertama</a>
                @endcan
            </x-daftar.kosong>
        </x-slot:kosong>
    </x-daftar.tabel>
</x-layouts.app>
