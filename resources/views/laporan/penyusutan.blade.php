@php $chip = \App\Support\FilterAktif::chip(request(), ['kategori' => ['Kategori', $pilihanKategori]]); @endphp

<x-layouts.app judul="Laporan keuangan aset" deskripsi="Nilai aset, jurnal, dan penyusutan sesuai periode yang dipilih."
               :remah="[['label' => 'Laporan keuangan aset', 'url' => route('laporan.nilai-aset')], ['label' => 'Penyusutan']]">
    <x-slot:aksi><x-laporan.cetak /></x-slot:aksi>

    <x-laporan.tab-akuntansi />

    <x-laporan.kendali :aksi="route('laporan.penyusutan')" :periode="$periode" :chip="$chip">
        <x-daftar.pilih nama="kategori" label="Kategori" :pilihan="$pilihanKategori" />
    </x-laporan.kendali>

    @if ($data['jumlah'] === 0)
        <section class="kartu">
            <x-daftar.kosong judul="Belum ada penyusutan pada periode ini"
                             pesan="Penyusutan berjalan otomatis setiap 1 Januari untuk tahun sebelumnya atau dapat dijalankan dari Transaksi → Penyusutan. Pastikan akun beban penyusutan dan akumulasi pada kategori sudah diatur."
                             ikon="arrow-trending-down" />
        </section>
    @else
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <x-kartu judul="Rekap per tahun" class="xl:col-span-1">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <caption class="sr-only">Rekap penyusutan per tahun</caption>
                        <thead class="border-b border-garis text-left text-teks-sekunder">
                            <tr><th scope="col" class="py-2 pr-3">Tahun</th><th scope="col" class="py-2 pr-3 text-right">Aset</th><th scope="col" class="py-2 text-right">Penyusutan</th></tr>
                        </thead>
                        <tbody class="divide-y divide-garis">
                            @foreach ($data['rekap_periode'] as $tahun => $r)
                                <tr><td class="py-2 pr-3 angka">{{ $tahun }}</td><td class="py-2 pr-3 text-right angka">{{ $r['jumlah_aset'] }}</td><td class="py-2 text-right"><x-uang :nilai="$r['nilai_sen'] / 100" /></td></tr>
                            @endforeach
                        </tbody>
                        <tfoot class="font-bold">
                            <tr><th scope="row" colspan="2" class="py-2 pr-3 text-left">Total</th><td class="py-2 text-right"><x-uang :nilai="$data['total']" /></td></tr>
                        </tfoot>
                    </table>
                </div>
            </x-kartu>

            <section class="kartu overflow-hidden xl:col-span-2">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <caption class="sr-only">{{ $judul }} — {{ $periode->label() }}</caption>
                        <thead class="bg-latar text-left text-teks-sekunder">
                            <tr>
                                <th scope="col" class="px-4 py-3">Tahun</th>
                                <th scope="col" class="px-4 py-3">Aset</th>
                                <th scope="col" class="px-4 py-3 text-right">Penyusutan</th>
                                <th scope="col" class="px-4 py-3 text-right">Akumulasi</th>
                                <th scope="col" class="px-4 py-3 text-right">Nilai buku</th>
                            </tr>
                        </thead>
                        @foreach ($data['kelompok'] as $kategori => $k)
                            <tbody class="divide-y divide-garis border-t border-garis">
                                <tr class="bg-sorot"><th scope="rowgroup" colspan="5" class="px-4 py-2 text-left font-bold">{{ $kategori }}</th></tr>
                                @foreach ($k['baris'] as $b)
                                    <tr>
                                        <td class="px-4 py-2 angka">{{ $b['periode'] }}</td>
                                        <td class="px-4 py-2"><span class="font-semibold">{{ $b['kode'] }}</span> – {{ $b['nama'] }}</td>
                                        <td class="px-4 py-2 text-right"><x-uang :nilai="$b['nilai_sen'] / 100" /></td>
                                        <td class="px-4 py-2 text-right"><x-uang :nilai="$b['akumulasi_sen'] / 100" /></td>
                                        <td class="px-4 py-2 text-right"><x-uang :nilai="$b['buku_sen'] / 100" /></td>
                                    </tr>
                                @endforeach
                                <tr class="font-semibold">
                                    <th scope="row" colspan="2" class="px-4 py-2 text-right">Subtotal {{ $kategori }}</th>
                                    <td class="px-4 py-2 text-right"><x-uang :nilai="$k['subtotal_sen'] / 100" /></td>
                                    <td colspan="2"></td>
                                </tr>
                            </tbody>
                        @endforeach
                        <tfoot class="border-t-2 border-teks text-base font-bold">
                            <tr>
                                <th scope="row" colspan="2" class="px-4 py-3 text-right">Total</th>
                                <td class="px-4 py-3 text-right"><x-uang :nilai="$data['total']" /></td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        </div>
    @endif
</x-layouts.app>
