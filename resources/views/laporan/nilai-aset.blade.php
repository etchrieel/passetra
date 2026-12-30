@php
    $chip = \App\Support\FilterAktif::chip(request(), ['kategori' => ['Kategori', $pilihanKategori]]);
    $t = $data['total'];
    $perolehan = (float) $t['perolehan'];
    $persen = fn ($a) => $perolehan > 0 ? str_replace('.', ',', round((float) $a / $perolehan * 100, 1)).'%' : '0%';
    $perKategori = collect($data['kelompok'])->map(fn ($k, $nama) => [
        'nama' => $nama,
        'unit' => $k['baris']->count(),
        'perolehan' => (float) $k['subtotal']['perolehan'],
        'akumulasi' => (float) $k['subtotal']['akumulasi'],
        'buku' => (float) $k['subtotal']['buku'],
    ])->values();
    $grafik = $perKategori->sortByDesc('buku')->take(6)->values()->map(fn ($k, $i) => [
        'label' => \Illuminate\Support\Str::limit($k['nama'], 18),
        'periode' => $k['nama'],
        'jumlah' => (int) round($k['buku']),
        'teks' => number_format($k['buku'] / 1000000, 1, ',', '.').' jt',
        'kini' => $i === 0,
    ]);
@endphp

<x-layouts.app judul="Laporan keuangan aset" deskripsi="Nilai aset, jurnal, dan penyusutan sesuai periode yang dipilih."
               :remah="[['label' => 'Laporan keuangan aset'], ['label' => 'Nilai aset']]">
    <x-slot:aksi><x-laporan.cetak /></x-slot:aksi>

    <x-laporan.tab-akuntansi />

    <x-laporan.kendali :aksi="route('laporan.nilai-aset')" :periode="$periode" :chip="$chip">
        <x-daftar.pilih nama="kategori" label="Kategori" :pilihan="$pilihanKategori" semua="Semua kategori" />
    </x-laporan.kendali>

    @if ($data['jumlah'] === 0)
        <section class="kartu">
            <x-daftar.kosong judul="Belum ada aset pada periode ini"
                             pesan="Tambahkan aset lama di Master data → Aset, atau catat pengadaan. Laporan terisi otomatis dari data aset dan penyusutan." ikon="banknotes" />
        </section>
    @else
        {{-- Kartu statistik --}}
        <section aria-label="Ringkasan nilai aset" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                ['Total aset', number_format($data['jumlah'], 0, ',', '.').' unit', 'cube', 'Posisi per '.\Illuminate\Support\Carbon::parse(min($periode->sampai, now()->toDateString()))->translatedFormat('d M Y'), false],
                ['Nilai perolehan', \App\Support\Uang::format($t['perolehan'], false), 'banknotes', 'Harga beli seluruh aset aktif', false],
                ['Akumulasi penyusutan', \App\Support\Uang::format($t['akumulasi'], false), 'arrow-trending-down', $persen($t['akumulasi']).' dari nilai perolehan', false],
                ['Nilai buku', \App\Support\Uang::format($t['buku'], false), 'square-3-stack-3d', $persen($t['buku']).' dari nilai perolehan', true],
            ] as [$judul, $nilai, $ikon, $sub, $sorot])
                <article class="kartu p-5 {{ $sorot ? 'border-aksi-lembut bg-sorot' : '' }}">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $sorot ? 'bg-aksi text-white' : 'bg-aksi-lembut text-aksi' }}"><x-ikon :nama="$ikon" class="h-5 w-5" /></span>
                    <h3 class="mt-3 text-xs text-teks-sekunder">{{ $judul }}</h3>
                    <p class="mt-0.5 text-xl font-bold {{ $sorot ? 'text-aksi' : '' }}">{{ $nilai }}</p>
                    <p class="text-xs text-teks-redup">{{ $sub }}</p>
                </article>
            @endforeach
        </section>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-5">
            <x-kartu judul="Nilai buku per kategori" keterangan="Dalam juta rupiah · per akhir periode" class="xl:col-span-3">
                <x-slot:aksi><span class="rounded-lg border border-garis-tegas px-2 py-1 text-xs text-teks-sekunder">TA {{ \App\Support\TahunAjaran::label() }}</span></x-slot:aksi>
                <x-grafik.batang :data="$grafik" judul="Nilai buku per kategori" satuan="" tinggi="h-56" />
            </x-kartu>

            <x-kartu judul="Komposisi unit per kategori" :keterangan="'Total '.$data['jumlah'].' unit'" class="xl:col-span-2">
                <ul class="space-y-3">
                    @foreach ($perKategori->sortByDesc('unit') as $k)
                        @php $p = $data['jumlah'] > 0 ? round($k['unit'] / $data['jumlah'] * 100, 1) : 0; @endphp
                        <li>
                            <div class="flex items-baseline justify-between gap-2 text-sm">
                                <span class="truncate">{{ $k['nama'] }}</span>
                                <span><strong class="angka">{{ $k['unit'] }}</strong> <span class="angka w-12 text-xs text-teks-redup">{{ str_replace('.', ',', $p) }}%</span></span>
                            </div>
                            <div class="mt-1 h-2 rounded-full bg-netral-latar" aria-hidden="true"><div class="h-2 rounded-full bg-aksi" style="width: {{ $p }}%"></div></div>
                        </li>
                    @endforeach
                </ul>
            </x-kartu>
        </div>

        <section class="kartu overflow-hidden" aria-labelledby="judul-rincian-kategori">
            <div class="px-5 pb-3 pt-5">
                <h2 id="judul-rincian-kategori" class="text-base font-bold">Rincian per kategori</h2>
                <p class="text-xs text-teks-redup">Nilai dalam rupiah</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <caption class="sr-only">Rincian nilai aset per kategori — {{ $periode->label() }}</caption>
                    <thead class="kepala-tabel border-y border-garis text-left">
                        <tr>
                            <th scope="col" class="px-5 py-2.5">Kategori</th>
                            <th scope="col" class="px-3 py-2.5 text-right">Unit</th>
                            <th scope="col" class="px-3 py-2.5 text-right">Nilai perolehan</th>
                            <th scope="col" class="px-3 py-2.5 text-right">Akumulasi penyusutan</th>
                            <th scope="col" class="px-3 py-2.5 text-right">Nilai buku</th>
                            <th scope="col" class="px-5 py-2.5 text-right">% nilai buku</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-garis">
                        @foreach ($perKategori as $k)
                            <tr>
                                <th scope="row" class="px-5 py-3 text-left font-normal">{{ $k['nama'] }}</th>
                                <td class="angka px-3 py-3 text-right">{{ $k['unit'] }}</td>
                                <td class="angka px-3 py-3 text-right">{{ number_format($k['perolehan'], 0, ',', '.') }}</td>
                                <td class="angka px-3 py-3 text-right">{{ number_format($k['akumulasi'], 0, ',', '.') }}</td>
                                <td class="angka px-3 py-3 text-right font-semibold">{{ number_format($k['buku'], 0, ',', '.') }}</td>
                                <td class="angka px-5 py-3 text-right text-teks-sekunder">{{ $k['perolehan'] > 0 ? str_replace('.', ',', round($k['buku'] / $k['perolehan'] * 100, 1)).'%' : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-latar-tabel font-bold">
                        <tr>
                            <th scope="row" class="px-5 py-3 text-left">Total</th>
                            <td class="angka px-3 py-3 text-right">{{ $data['jumlah'] }}</td>
                            <td class="angka px-3 py-3 text-right">{{ number_format((float) $t['perolehan'], 0, ',', '.') }}</td>
                            <td class="angka px-3 py-3 text-right">{{ number_format((float) $t['akumulasi'], 0, ',', '.') }}</td>
                            <td class="angka px-3 py-3 text-right text-aksi">{{ number_format((float) $t['buku'], 0, ',', '.') }}</td>
                            <td class="angka px-5 py-3 text-right">{{ $persen($t['buku']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <p class="flex items-center gap-2 border-t border-garis px-5 py-3 text-xs text-teks-sekunder">
                <x-ikon nama="information-circle" class="h-4 w-4" /> Nilai buku = perolehan − akumulasi penyusutan (metode garis lurus). Penyusutan periode ini: <x-uang :nilai="$t['susut_periode']" :sen="false" />.
            </p>
        </section>

        <details class="kartu overflow-hidden">
            <summary class="flex min-h-12 cursor-pointer items-center gap-2 px-5 text-sm font-semibold hover:text-aksi"><x-ikon nama="table-cells" class="h-4 w-4" /> Rincian per aset ({{ $data['jumlah'] }} aset)</summary>
            <div class="overflow-x-auto border-t border-garis">
                <table class="w-full text-sm">
                    <caption class="sr-only">Rincian nilai per aset</caption>
                    <thead class="kepala-tabel text-left">
                        <tr>
                            <th scope="col" class="px-5 py-2.5">Kode</th><th scope="col" class="px-3 py-2.5">Nama aset</th><th scope="col" class="px-3 py-2.5">Tgl perolehan</th>
                            <th scope="col" class="px-3 py-2.5 text-right">Perolehan</th><th scope="col" class="px-3 py-2.5 text-right">Penyusutan periode</th>
                            <th scope="col" class="px-3 py-2.5 text-right">Akumulasi</th><th scope="col" class="px-5 py-2.5 text-right">Nilai buku</th>
                        </tr>
                    </thead>
                    @foreach ($data['kelompok'] as $kategori => $k)
                        <tbody class="divide-y divide-garis border-t border-garis">
                            <tr class="bg-sorot"><th scope="rowgroup" colspan="7" class="px-5 py-2 text-left text-xs font-bold">{{ $kategori }}</th></tr>
                            @foreach ($k['baris'] as $b)
                                <tr>
                                    <td class="kode px-5 py-2">{{ $b['kode'] }}</td><td class="px-3 py-2">{{ $b['nama'] }}</td><td class="px-3 py-2">{{ $b['tanggal_perolehan'] }}</td>
                                    <td class="angka px-3 py-2 text-right">{{ number_format($b['perolehan_sen'] / 100, 0, ',', '.') }}</td>
                                    <td class="angka px-3 py-2 text-right">{{ number_format($b['susut_periode_sen'] / 100, 0, ',', '.') }}</td>
                                    <td class="angka px-3 py-2 text-right">{{ number_format($b['akumulasi_sen'] / 100, 0, ',', '.') }}</td>
                                    <td class="angka px-5 py-2 text-right font-semibold">{{ number_format($b['buku_sen'] / 100, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                </table>
            </div>
        </details>
    @endif
</x-layouts.app>
