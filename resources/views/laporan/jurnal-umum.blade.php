@php $chip = \App\Support\FilterAktif::chip(request(), ['jenis' => ['Jenis', $pilihanJenis]]); @endphp

<x-layouts.app judul="Laporan keuangan aset" deskripsi="Nilai aset, jurnal, dan penyusutan sesuai periode yang dipilih."
               :remah="[['label' => 'Laporan keuangan aset', 'url' => route('laporan.nilai-aset')], ['label' => 'Jurnal umum']]">
    <x-slot:aksi><x-laporan.cetak /></x-slot:aksi>

    <x-laporan.tab-akuntansi />

    <x-laporan.kendali :aksi="route('laporan.jurnal-umum')" :periode="$periode" :chip="$chip">
        <x-daftar.pilih nama="jenis" label="Jenis jurnal" :pilihan="$pilihanJenis" />
    </x-laporan.kendali>

    @if ($data['jumlah_draf'] > 0)
        <p role="status" class="flex gap-2 rounded-md bg-peringatan-latar px-4 py-3 text-sm text-peringatan">
            <x-ikon nama="exclamation-triangle" class="h-5 w-5 shrink-0" />
            <span>{{ $data['jumlah_draf'] }} jurnal Draf pada periode ini belum masuk laporan karena akunnya belum diatur.
                <a href="{{ route('jurnal.index', ['status' => 'draf']) }}" class="font-semibold underline">Lihat jurnal Draf</a>.</span>
        </p>
    @endif

    <section class="kartu overflow-hidden">
        @if ($data['jurnal']->isEmpty())
            <x-daftar.kosong judul="Belum ada jurnal pada periode ini"
                             pesan="Jurnal terbentuk otomatis dari pengadaan yang dibayar, perbaikan berbiaya, penyusutan bulanan, dan penghapusan yang disetujui." ikon="book-open" />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <caption class="sr-only">{{ $judul }} — {{ $periode->label() }}</caption>
                    <thead class="bg-latar text-left text-teks-sekunder">
                        <tr>
                            <th scope="col" class="px-4 py-3">Tanggal</th>
                            <th scope="col" class="px-4 py-3">No. jurnal / transaksi</th>
                            <th scope="col" class="px-4 py-3">Akun</th>
                            <th scope="col" class="px-4 py-3">Keterangan</th>
                            <th scope="col" class="px-4 py-3 text-right">Debit</th>
                            <th scope="col" class="px-4 py-3 text-right">Kredit</th>
                        </tr>
                    </thead>
                    @foreach ($data['jurnal'] as $j)
                        <tbody class="border-t border-garis">
                            @foreach ($j->detail as $i => $d)
                                <tr class="align-top">
                                    @if ($i === 0)
                                        <td class="px-4 py-2" rowspan="{{ $j->detail->count() }}">{{ $j->tanggal->format('d-m-Y') }}</td>
                                        <td class="px-4 py-2" rowspan="{{ $j->detail->count() }}">
                                            <a href="{{ route('jurnal.show', $j) }}" class="tautan">{{ $j->nomor }}</a>
                                            <p class="text-teks-sekunder">{{ $j->nomor_sumber }}</p>
                                        </td>
                                    @endif
                                    <td class="px-4 py-2 {{ (float) $d->kredit > 0 ? 'pl-10' : '' }}">{{ $d->akun?->label }}</td>
                                    <td class="px-4 py-2 text-teks-sekunder">{{ $d->keterangan }}</td>
                                    <td class="px-4 py-2 text-right">@if ((float) $d->debit > 0)<x-uang :nilai="$d->debit" />@endif</td>
                                    <td class="px-4 py-2 text-right">@if ((float) $d->kredit > 0)<x-uang :nilai="$d->kredit" />@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                    <tfoot class="border-t-2 border-teks text-base font-bold">
                        <tr>
                            <th scope="row" colspan="4" class="px-4 py-3 text-right">Total ({{ $data['jurnal']->count() }} jurnal)</th>
                            <td class="px-4 py-3 text-right"><x-uang :nilai="$data['total_debit']" /></td>
                            <td class="px-4 py-3 text-right"><x-uang :nilai="$data['total_kredit']" /></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </section>
</x-layouts.app>
