@php $a = $data['aset']; @endphp

<x-layouts.app judul="Laporan manajemen aset" deskripsi="Rekap kondisi, peminjaman, perbaikan, dan penghapusan aset untuk periode yang dipilih."
               :remah="[['label' => 'Laporan'], ['label' => 'Laporan manajemen aset']]">
    <x-slot:aksi><x-laporan.cetak /></x-slot:aksi>
    <x-laporan.kendali :aksi="route('laporan.manajemen-aset')" :periode="$periode" />

    <section class="kartu overflow-hidden" aria-labelledby="judul-pratinjau-dokumen">
        <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-3">
            <h2 id="judul-pratinjau-dokumen" class="flex items-center gap-2 text-sm font-bold"><x-ikon nama="document-text" class="h-4 w-4 text-aksi" /> Pratinjau laporan</h2>
            <p class="text-xs text-teks-redup">Tampilan ini sama dengan hasil cetak PDF. Nomor laporan diberikan saat dicetak.</p>
        </div>
        <div class="bg-latar px-2 py-3 sm:px-6 sm:py-6">
            <iframe src="{{ request()->fullUrlWithQuery(['format' => 'pratinjau']) }}" title="Pratinjau dokumen Laporan Manajemen Aset"
                    class="mx-auto block h-[65vh] min-h-[480px] w-full max-w-[794px] rounded-sm bg-white shadow-lg sm:h-[1100px]"></iframe>
        </div>
    </section>

    <h2 class="pt-2 text-lg font-bold">Ringkasan interaktif</h2>

    {{-- Ringkasan aset --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <x-kartu judul="Ringkasan aset" keterangan="Posisi per akhir periode.">
            <p class="text-3xl font-bold angka">{{ $a['jumlah'] }} <span class="text-base font-normal text-teks-sekunder">aset aktif</span></p>
            <p class="mt-1 text-sm text-teks-sekunder">Nilai perolehan <x-uang :nilai="$a['total_perolehan_sen'] / 100" /></p>
            <dl class="mt-4 space-y-1 text-sm">
                @foreach ($a['per_status'] as $status => $n)
                    <div class="flex justify-between"><dt>{{ $status }}</dt><dd class="font-semibold angka">{{ $n }}</dd></div>
                @endforeach
            </dl>
        </x-kartu>
        <x-kartu judul="Kondisi aset">
            <dl class="space-y-1 text-sm">
                @forelse ($a['per_kondisi'] as $kondisi => $n)
                    <div class="flex justify-between"><dt>{{ $kondisi }}</dt><dd class="font-semibold angka">{{ $n }}</dd></div>
                @empty
                    <p class="text-teks-sekunder">Belum ada aset.</p>
                @endforelse
            </dl>
        </x-kartu>
        <x-kartu judul="Aset per kategori">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <caption class="sr-only">Aset per kategori</caption>
                    <thead class="border-b border-garis text-left text-teks-sekunder"><tr><th scope="col" class="py-1">Kategori</th><th scope="col" class="py-1 text-right">Jumlah</th><th scope="col" class="py-1 text-right">Nilai</th></tr></thead>
                    <tbody class="divide-y divide-garis">
                        @forelse ($a['per_kategori'] as $k)
                            <tr><td class="py-1">{{ $k['kategori'] }}</td><td class="py-1 text-right angka">{{ $k['jumlah'] }}</td><td class="py-1 text-right"><x-uang :nilai="$k['perolehan_sen'] / 100" :sen="false" /></td></tr>
                        @empty
                            <tr><td colspan="3" class="py-2 text-teks-sekunder">Belum ada aset.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-kartu>
    </div>

    {{-- Peminjaman per jenis peminjam --}}
    <x-kartu judul="Rekap peminjaman per jenis peminjam" :keterangan="$data['peminjaman']['jumlah'].' transaksi peminjaman pada periode ini.'">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <caption class="sr-only">Rekap peminjaman per jenis peminjam</caption>
                <thead class="border-b border-garis text-left text-teks-sekunder">
                    <tr>
                        <th scope="col" class="py-2 pr-4">Jenis peminjam</th>
                        <th scope="col" class="py-2 pr-4 text-right">Transaksi</th>
                        <th scope="col" class="py-2 pr-4 text-right">Aset dipinjam</th>
                        <th scope="col" class="py-2 pr-4 text-right">Peminjam</th>
                        <th scope="col" class="py-2 pr-4 text-right">Dikembalikan</th>
                        <th scope="col" class="py-2 pr-4 text-right">Masih dipinjam</th>
                        <th scope="col" class="py-2 pr-4 text-right">Terlambat</th>
                        <th scope="col" class="py-2 text-right">Ditolak</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis">
                    @foreach ($data['peminjaman']['rekap'] as $r)
                        <tr>
                            <th scope="row" class="py-2 pr-4 text-left font-semibold">{{ $r['jenis'] }}</th>
                            <td class="py-2 pr-4 text-right angka">{{ $r['transaksi'] }}</td>
                            <td class="py-2 pr-4 text-right angka">{{ $r['aset'] }}</td>
                            <td class="py-2 pr-4 text-right angka">{{ $r['peminjam'] }}</td>
                            <td class="py-2 pr-4 text-right angka">{{ $r['dikembalikan'] }}</td>
                            <td class="py-2 pr-4 text-right angka">{{ $r['dipinjam'] }}</td>
                            <td class="py-2 pr-4 text-right angka {{ $r['terlambat'] > 0 ? 'font-bold text-bahaya' : '' }}">{{ $r['terlambat'] }}</td>
                            <td class="py-2 text-right angka">{{ $r['ditolak'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-kartu>

    <x-kartu judul="Peminjaman terlambat (saat ini)">
        @if ($data['peminjaman']['terlambat']->isEmpty())
            <p class="flex items-center gap-2 text-sm text-berhasil"><x-ikon nama="check-circle" class="h-5 w-5" /> Tidak ada peminjaman yang terlambat.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <caption class="sr-only">Peminjaman terlambat</caption>
                    <thead class="border-b border-garis text-left text-teks-sekunder">
                        <tr><th scope="col" class="py-2 pr-4">Nomor</th><th scope="col" class="py-2 pr-4">Peminjam</th><th scope="col" class="py-2 pr-4">Jatuh tempo</th><th scope="col" class="py-2 pr-4 text-right">Terlambat</th><th scope="col" class="py-2">Aset</th></tr>
                    </thead>
                    <tbody class="divide-y divide-garis">
                        @foreach ($data['peminjaman']['terlambat'] as $p)
                            <tr>
                                <td class="py-2 pr-4"><a href="{{ route('transaksi.peminjaman.show', $p) }}" class="tautan">{{ $p->nomor }}</a></td>
                                <td class="py-2 pr-4">{{ $p->peminjam->nama }} ({{ $p->peminjam->jenis->label() }})</td>
                                <td class="py-2 pr-4">{{ $p->tanggal_jatuh_tempo->format('d-m-Y') }}</td>
                                <td class="py-2 pr-4 text-right font-semibold text-bahaya">{{ $p->hariTerlambat() }} hari</td>
                                <td class="py-2">{{ $p->aset->pluck('kode')->implode(', ') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-kartu>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <x-kartu judul="Pengadaan" :keterangan="$data['pengadaan']['jumlah'].' pengadaan pada periode ini.'">
            <dl class="space-y-1 text-sm">
                @forelse ($data['pengadaan']['per_status'] as $r)
                    <div class="flex justify-between gap-2"><dt>{{ $r['status'] }} ({{ $r['jumlah'] }})</dt><dd class="font-semibold"><x-uang :nilai="$r['nilai_sen'] / 100" /></dd></div>
                @empty
                    <p class="text-teks-sekunder">Tidak ada pengadaan.</p>
                @endforelse
            </dl>
        </x-kartu>
        <x-kartu judul="Perbaikan" :keterangan="$data['perbaikan']['jumlah'].' perbaikan pada periode ini.'">
            <dl class="space-y-1 text-sm">
                @foreach ($data['perbaikan']['per_status'] as $s => $n)
                    <div class="flex justify-between"><dt>{{ $s }}</dt><dd class="font-semibold angka">{{ $n }}</dd></div>
                @endforeach
                <div class="flex justify-between border-t border-garis pt-1"><dt>Total biaya</dt><dd class="font-semibold"><x-uang :nilai="$data['perbaikan']['biaya_sen'] / 100" /></dd></div>
            </dl>
        </x-kartu>
        <x-kartu judul="Penghapusan">
            <dl class="space-y-1 text-sm">
                @foreach ($data['penghapusan']['per_status'] as $s => $n)
                    <div class="flex justify-between"><dt>{{ $s }}</dt><dd class="font-semibold angka">{{ $n }}</dd></div>
                @endforeach
                <div class="flex justify-between border-t border-garis pt-1"><dt>Nilai buku dihapus</dt><dd class="font-semibold"><x-uang :nilai="$data['penghapusan']['nilai_buku_sen'] / 100" /></dd></div>
            </dl>
        </x-kartu>
    </div>
</x-layouts.app>
