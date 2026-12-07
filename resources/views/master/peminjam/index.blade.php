@php
    $opsiKelas = $pilihanKelas->mapWithKeys(fn ($k) => [$k => $k])->all();
    $chip = \App\Support\FilterAktif::chip(request(), [
        'kelas' => ['Kelas'],
        'aktif' => ['Status', ['1' => 'Aktif', '0' => 'Nonaktif']],
    ]);
    $difilter = $chip !== [] || request()->filled('cari') || request()->filled('status') || request()->filled('jenis');
@endphp

<x-layouts.app judul="Peminjam" deskripsi="Siswa, guru, dan tenaga kependidikan yang boleh meminjam aset." :remah="[['label' => 'Master data'], ['label' => 'Peminjam']]">
    <x-slot:aksi>
        @can('impor', \App\Models\Peminjam::class)
            <a href="{{ route('master.impor.form', 'peminjam') }}" class="tombol-sekunder"><x-ikon nama="arrow-up-tray" class="h-5 w-5" /> Impor Excel</a>
        @endcan
        @can('create', \App\Models\Peminjam::class)
            <a href="{{ route('master.peminjam.create') }}" class="tombol-utama"><x-ikon nama="plus" class="h-5 w-5" /> Tambah peminjam</a>
        @endcan
    </x-slot:aksi>
    <x-daftar.tab :label="'Saring menurut jenis peminjam'" :item="\App\Support\TabStatus::buat(request(), 'jenis', $pilihanJenis, fn () => \App\Models\Peminjam::query(), fn ($q, $v) => $q->jenis($v))" />


    <x-daftar.filter :aksi="route('master.peminjam.index')" :chip="$chip" :tetap="['jenis']" placeholderCari="Nama, NIS/NISN, NIP/NIY, kelas, atau jabatan">
        <x-daftar.pilih nama="kelas" label="Kelas (siswa)" :pilihan="$opsiKelas" />
        <x-daftar.pilih nama="aktif" label="Status" :pilihan="['1' => 'Aktif', '0' => 'Nonaktif']" />
    </x-daftar.filter>

    <x-daftar.tabel :data="$peminjam" satuan="peminjam" keterangan="Daftar peminjam: siswa, guru, dan tenaga kependidikan">
        <x-slot:kepala>
            <tr>
                <th scope="col" class="px-5 py-3 font-semibold">Nama</th>
                <th scope="col" class="px-5 py-3 font-semibold">Jenis</th>
                <th scope="col" class="px-5 py-3 font-semibold">Nomor induk</th>
                <th scope="col" class="px-5 py-3 font-semibold">Kelas / jabatan</th>
                <th scope="col" class="px-5 py-3 font-semibold">No. HP</th>
                <th scope="col" class="px-5 py-3 text-right font-semibold">Peminjaman</th>
                <th scope="col" class="px-5 py-3 font-semibold">Status</th>
                <th scope="col" class="px-5 py-3"><span class="sr-only">Aksi</span></th>
            </tr>
        </x-slot:kepala>

        @foreach ($peminjam as $p)
            <tr>
                <td class="px-5 py-3"><a href="{{ route('master.peminjam.show', $p) }}" class="tautan">{{ $p->nama }}</a></td>
                <td class="px-5 py-3"><x-status :tampilan="$p->jenis" /></td>
                <td class="px-5 py-3 angka">
                    <span class="sr-only">{{ $p->jenis->labelNomorInduk() }}: </span>{{ $p->nomor_induk }}
                </td>
                <td class="px-5 py-3">{{ $p->keterangan_singkat ?: '—' }}</td>
                <td class="px-5 py-3">{{ $p->no_hp ?: '—' }}</td>
                <td class="px-5 py-3 text-right angka">{{ $p->peminjaman_count }}</td>
                <td class="px-5 py-3">
                    <x-status :tampilan="$p->aktif ? ['label' => 'Aktif', 'ikon' => 'check-circle', 'nada' => 'berhasil'] : ['label' => 'Nonaktif', 'ikon' => 'minus-circle', 'nada' => 'netral']" />
                </td>
                <td class="px-5 py-3">
                    <div class="flex justify-end gap-1">
                        @can('update', $p)
                            <a href="{{ route('master.peminjam.edit', $p) }}" class="tombol-teks">Ubah<span class="sr-only"> {{ $p->nama }}</span></a>
                        @endcan
                        @can('delete', $p)
                            <x-tombol-konfirmasi :aksi="route('master.peminjam.destroy', $p)" metode="DELETE" varian="teks" label="Hapus"
                                                 :pesan="'Hapus peminjam '.$p->nama.'?'" />
                        @endcan
                    </div>
                </td>
            </tr>
        @endforeach

        <x-slot:kosong>
            <x-daftar.kosong judul="Belum ada peminjam"
                             pesan="Langkah pertama: tambahkan siswa, guru, dan tenaga kependidikan satu per satu, atau impor sekaligus dari berkas Excel memakai templat yang disediakan."
                             :difilter="$difilter" :aturUlang="route('master.peminjam.index')" ikon="user-group">
                @can('impor', \App\Models\Peminjam::class)
                    <a href="{{ route('master.impor.form', 'peminjam') }}" class="tombol-sekunder"><x-ikon nama="arrow-up-tray" class="h-5 w-5" /> Impor dari Excel</a>
                @endcan
                @can('create', \App\Models\Peminjam::class)
                    <a href="{{ route('master.peminjam.create') }}" class="tombol-utama"><x-ikon nama="plus" class="h-5 w-5" /> Tambah peminjam pertama</a>
                @endcan
            </x-daftar.kosong>
        </x-slot:kosong>
    </x-daftar.tabel>
</x-layouts.app>
