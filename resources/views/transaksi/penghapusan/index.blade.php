@php
    $chip = \App\Support\FilterAktif::chip(request(), [], $periode);
    $difilter = $chip !== [] || request()->filled('cari') || request()->filled('status') || request()->filled('jenis');
@endphp

<x-layouts.app judul="Penghapusan aset" deskripsi="Usulan Sarpras dibantu skor AI; keputusan akhir ada di Kepala Sekolah." :remah="[['label' => 'Transaksi'], ['label' => 'Penghapusan']]">
    <x-slot:aksi>
        <a href="{{ route('transaksi.penghapusan.rekomendasi') }}" class="tombol-sekunder"><x-ikon nama="scale" class="h-5 w-5" /> Rekomendasi (dibantu AI)</a>
        @can('create', \App\Models\Penghapusan::class)
            <a href="{{ route('transaksi.penghapusan.create') }}" class="tombol-utama"><x-ikon nama="plus" class="h-5 w-5" /> Usulkan penghapusan</a>
        @endcan
    </x-slot:aksi>
    <x-daftar.tab :label="'Saring menurut status'" :item="\App\Support\TabStatus::buat(request(), 'status', $pilihanStatus, fn () => \App\Models\Penghapusan::query(), fn ($q, $v) => $q->status($v))" />


    <x-daftar.filter :aksi="route('transaksi.penghapusan.index')" :chip="$chip" :tetap="['status']" placeholderCari="Nomor atau alasan">
        <x-daftar.periode :periode="$periode" />
    </x-daftar.filter>

    <x-daftar.tabel :data="$penghapusan" satuan="usulan" keterangan="Daftar usulan penghapusan aset">
        <x-slot:kepala>
            <tr>
                <th scope="col" class="px-5 py-3 font-semibold">Nomor</th>
                <th scope="col" class="px-5 py-3 font-semibold">Aset</th>
                <th scope="col" class="px-5 py-3 font-semibold">Tanggal usul</th>
                <th scope="col" class="px-5 py-3 font-semibold">Skor rekomendasi</th>
                <th scope="col" class="px-5 py-3 font-semibold">Status</th>
            </tr>
        </x-slot:kepala>

        @foreach ($penghapusan as $p)
            <tr>
                <td class="px-5 py-3 font-semibold"><a href="{{ route('transaksi.penghapusan.show', $p) }}" class="tautan">{{ $p->nomor }}</a></td>
                <td class="px-5 py-3">{{ $p->aset->kode }} – {{ $p->aset->nama }}</td>
                <td class="px-5 py-3">{{ $p->tanggal_usul->format('d-m-Y') }}</td>
                <td class="px-5 py-3">
                    @if ($p->rekomendasi)
                        <span class="inline-flex items-center gap-2"><x-status :tampilan="$p->rekomendasi->hasil" /> <span class="angka">{{ number_format((float) $p->rekomendasi->skor, 1, ',', '.') }}</span></span>
                    @else
                        <span class="text-teks-redup">Tanpa skor</span>
                    @endif
                </td>
                <td class="px-5 py-3"><x-status :tampilan="$p->status" /></td>
            </tr>
        @endforeach

        <x-slot:kosong>
            <x-daftar.kosong judul="Belum ada usulan penghapusan"
                             pesan="Langkah pertama: buka halaman Rekomendasi untuk menghitung skor aset, lalu usulkan aset yang layak dihapus. Keputusan ada di Kepala Sekolah."
                             :difilter="$difilter" :aturUlang="route('transaksi.penghapusan.index')" ikon="archive-box-x-mark">
                <a href="{{ route('transaksi.penghapusan.rekomendasi') }}" class="tombol-utama"><x-ikon nama="scale" class="h-5 w-5" /> Buka rekomendasi</a>
            </x-daftar.kosong>
        </x-slot:kosong>
    </x-daftar.tabel>
</x-layouts.app>
