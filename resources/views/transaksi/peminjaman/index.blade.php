@php
    $chip = \App\Support\FilterAktif::chip(request(), [
        'jenis_peminjam' => ['Jenis peminjam', $pilihanJenisPeminjam],
    ], $periode);
    $difilter = $chip !== [] || request()->filled('cari') || request()->filled('status') || request()->filled('jenis');
@endphp

<x-layouts.app judul="Peminjaman dan pengembalian" deskripsi="Pengembalian tidak perlu dicatat terpisah: cukup ubah status peminjaman menjadi Sudah dikembalikan." :remah="[['label' => 'Transaksi'], ['label' => 'Peminjaman']]">
    <x-slot:aksi>
        <a href="{{ route('transaksi.peminjaman.index', ['status' => 'terlambat']) }}" class="tombol-sekunder">
            <x-ikon nama="exclamation-triangle" class="h-5 w-5" /> Lihat yang terlambat
        </a>
        @can('create', \App\Models\Peminjaman::class)
            <a href="{{ route('transaksi.peminjaman.create') }}" class="tombol-utama"><x-ikon nama="plus" class="h-5 w-5" /> Catat peminjaman</a>
        @endcan
    </x-slot:aksi>
    <section class="kartu flex flex-wrap items-center gap-4 px-4 py-4 sm:gap-6 sm:px-6 sm:py-5" aria-label="Alur peminjaman">
        <div class="w-full sm:max-w-56">
            <h2 class="text-base font-bold">Alur peminjaman</h2>
            <p class="text-xs text-teks-sekunder">Satu catatan dari diajukan sampai dikembalikan. Status <strong class="text-bahaya">Terlambat</strong> muncul otomatis bila lewat jatuh tempo.</p>
        </div>
        <ol class="flex w-full flex-col gap-3 text-left sm:grid sm:flex-1 sm:grid-cols-3 sm:gap-2 sm:text-center">
            @foreach ([['Diajukan', 'Sarpras mencatat'], ['Dipinjam', 'Aset diserahkan'], ['Sudah dikembalikan', 'Klik Tandai dikembalikan']] as $i => [$j, $k])
                <li class="relative flex items-start gap-3 sm:flex-col sm:items-center sm:gap-0">
                    @unless ($loop->last)<span class="absolute left-4 top-8 -bottom-3 w-0.5 bg-garis-tegas sm:bottom-auto sm:left-1/2 sm:top-4 sm:h-0.5 sm:w-full" aria-hidden="true"></span>@endunless
                    <span class="relative z-10 flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-garis-tegas bg-permukaan text-sm font-bold text-teks-sekunder">{{ $i + 1 }}</span>
                    <span class="flex flex-col sm:mt-2 sm:items-center">
                        <span class="text-xs font-semibold">{{ $j }}</span>
                        <span class="text-[11px] text-teks-redup">{{ $k }}</span>
                    </span>
                </li>
            @endforeach
        </ol>
    </section>
    <x-daftar.tab :label="'Saring menurut status'" :item="\App\Support\TabStatus::buat(request(), 'status', $pilihanStatus, fn () => \App\Models\Peminjaman::query(), fn ($q, $v) => $q->status($v))" />


    <x-daftar.filter :aksi="route('transaksi.peminjaman.index')" :chip="$chip" :tetap="['status']" placeholderCari="Nomor, keperluan, nama atau nomor induk peminjam">
        <x-daftar.pilih nama="jenis_peminjam" label="Jenis peminjam" :pilihan="$pilihanJenisPeminjam" />
        <x-daftar.periode :periode="$periode" />
    </x-daftar.filter>

    <x-daftar.tabel :data="$peminjaman" satuan="peminjaman" keterangan="Daftar peminjaman">
        <x-slot:kepala>
            <tr>
                <th scope="col" class="px-5 py-3 font-semibold">Nomor</th>
                <th scope="col" class="px-5 py-3 font-semibold">Peminjam</th>
                <th scope="col" class="px-5 py-3 font-semibold">Tanggal pinjam</th>
                <th scope="col" class="px-5 py-3 font-semibold">Jatuh tempo</th>
                <th scope="col" class="px-5 py-3 text-right font-semibold">Aset</th>
                <th scope="col" class="px-5 py-3 font-semibold">Status</th>
                <th scope="col" class="px-5 py-3 text-right font-semibold">Aksi</th>
            </tr>
        </x-slot:kepala>

        @foreach ($peminjaman as $p)
            <tr @class(['bg-sorot' => $p->sedangTerlambat()])>
                <td class="px-5 py-3"><a href="{{ route('transaksi.peminjaman.show', $p) }}" class="kode hover:text-aksi">{{ $p->nomor }}</a></td>
                <td class="px-5 py-3">
                    <p class="font-semibold">{{ $p->peminjam->nama }}</p>
                    <p class="text-teks-sekunder">{{ $p->peminjam->jenis->label() }} · {{ $p->peminjam->keterangan_singkat ?? '—' }}</p>
                </td>
                <td class="whitespace-nowrap px-5 py-3">{{ $p->tanggal_pinjam->translatedFormat('d M Y') }}</td>
                <td class="px-5 py-3">
                    <span class="whitespace-nowrap {{ $p->sedangTerlambat() ? 'font-semibold text-bahaya' : '' }}">{{ $p->tanggal_jatuh_tempo->translatedFormat('d M Y') }}</span>
                    @if ($p->sedangTerlambat())
                        <p class="whitespace-nowrap text-xs font-semibold text-bahaya">Lewat {{ $p->hariTerlambat() }} hari</p>
                    @endif
                </td>
                <td class="px-5 py-3 text-right angka">{{ $p->detail_count }}</td>
                <td class="px-5 py-3"><x-status :tampilan="$p->statusTampilan()" /></td>
                <td class="px-5 py-3">
                    <div class="flex justify-end gap-1">
                        @can('serahkan', $p)
                            <x-tombol-konfirmasi :aksi="route('transaksi.peminjaman.serahkan', $p)" label="Serahkan aset" :pesan="'Serahkan aset peminjaman '.$p->nomor.' ke '.$p->peminjam->nama.'? Ketersediaan aset diperiksa ulang.'" />
                            @can('tolak', $p)
                                <a href="{{ route('transaksi.peminjaman.show', $p) }}" class="tombol-teks text-teks-sekunder">Tolak<span class="sr-only"> {{ $p->nomor }}</span></a>
                            @endcan
                        @elsecan('kembalikan', $p)
                            <a href="{{ route('transaksi.peminjaman.show', $p) }}#pengembalian" class="tombol-bahaya whitespace-nowrap"><x-ikon nama="arrow-uturn-left" class="h-4 w-4" /> Tandai dikembalikan<span class="sr-only"> {{ $p->nomor }}</span></a>
                        @else
                            <a href="{{ route('transaksi.peminjaman.show', $p) }}" class="tombol-teks text-teks-sekunder"><x-ikon nama="eye" class="h-4 w-4" /> Lihat<span class="sr-only"> {{ $p->nomor }}</span></a>
                        @endcan
                    </div>
                </td>
            </tr>
        @endforeach

        <x-slot:kosong>
            <x-daftar.kosong judul="Belum ada peminjaman"
                             pesan="Langkah pertama: pastikan peminjam (siswa, guru, tenaga kependidikan) dan aset sudah ada di Master data, lalu catat pengajuan peminjaman."
                             :difilter="$difilter" :aturUlang="route('transaksi.peminjaman.index')" ikon="arrow-right-circle">
                @can('create', \App\Models\Peminjaman::class)
                    <a href="{{ route('transaksi.peminjaman.create') }}" class="tombol-utama"><x-ikon nama="plus" class="h-5 w-5" /> Catat peminjaman pertama</a>
                @endcan
            </x-daftar.kosong>
        </x-slot:kosong>
    </x-daftar.tabel>

    <p class="flex items-center gap-2 rounded-xl bg-informasi-latar px-4 py-3 text-sm text-informasi">
        <x-ikon nama="information-circle" class="h-5 w-5 shrink-0" />
        <span>Peminjaman dan pengembalian <strong>tidak membuat jurnal</strong>, karena aset hanya berpindah tangan: nilai aset dan kas sekolah tidak berubah.</span>
    </p>
</x-layouts.app>
