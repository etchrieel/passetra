@php
    $opsiKategori = $pilihanKategori->pluck('nama', 'id')->all();
    $opsiPeriode = $periodeTersedia->mapWithKeys(fn ($p) => [$p => $p])->all();
    if (! isset($opsiPeriode[$periode])) {
        $opsiPeriode = [$periode => $periode] + $opsiPeriode;
    }
    $chip = \App\Support\FilterAktif::chip(request(), ['kategori' => ['Kategori', $opsiKategori]]);
    $difilter = $chip !== [] || request()->filled('cari');
@endphp

<x-layouts.app judul="Penyusutan" :remah="[['label' => 'Transaksi'], ['label' => 'Penyusutan']]">
    @can('jalankan', \App\Models\Penyusutan::class)
        <x-kartu judul="Jalankan penyusutan tahunan"
                 keterangan="Metode garis lurus, diproses dan dijurnal setahun sekali per 31 Desember. Otomatis berjalan tiap {{ config('passetra.penyusutan.jadwal_tanggal') }} Januari pukul {{ config('passetra.penyusutan.jadwal_jam') }} untuk tahun sebelumnya; tahun berjalan dapat dijalankan manual mulai Desember. Aset yang diperoleh di tengah tahun hanya disusutkan sejak bulan berikutnya. Satu tahun tidak pernah disusutkan dua kali; nilai buku tidak turun di bawah nilai residu.">
            <form method="POST" action="{{ route('transaksi.penyusutan.jalankan') }}" novalidate class="flex flex-wrap items-end gap-4"
                  x-data @submit.prevent="$dispatch('konfirmasi', { pesan: 'Jalankan penyusutan tahun ' + $el.periode.value + '? Jurnal akan dibentuk untuk setiap aset.', form: $el })">
                @csrf
                <x-isian.teks nama="periode" label="Tahun" tipe="number" :nilai="\App\Services\PenyusutanService::tahunTerakhirBolehDiproses()"
                              min="2000" max="{{ \App\Services\PenyusutanService::tahunTerakhirBolehDiproses() }}" step="1" class="w-40" wajib />
                <button type="submit" class="tombol-utama"><x-ikon nama="play" class="h-5 w-5" /> Jalankan</button>
            </form>
        </x-kartu>
    @endcan

    @if (session('penyusutan_dilewati'))
        <section role="alert" class="kartu border-peringatan p-5">
            <h2 class="flex items-center gap-2 text-lg font-bold text-peringatan"><x-ikon nama="exclamation-triangle" class="h-5 w-5" /> Aset yang dilewati</h2>
            <p class="mt-1 text-sm text-teks-sekunder">Aset berikut tidak disusutkan pada proses terakhir. Perbaiki penyebabnya lalu jalankan ulang periode yang sama; aset yang sudah disusutkan tidak akan diulang.</p>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-sm">
                    <caption class="sr-only">Aset yang dilewati saat penyusutan</caption>
                    <thead class="border-b border-garis text-left text-teks-sekunder">
                        <tr><th scope="col" class="py-2 pr-4">Kode</th><th scope="col" class="py-2 pr-4">Nama</th><th scope="col" class="py-2">Penyebab & cara memperbaiki</th></tr>
                    </thead>
                    <tbody class="divide-y divide-garis">
                        @foreach (session('penyusutan_dilewati') as $d)
                            <tr><td class="py-2 pr-4 font-semibold">{{ $d['kode'] }}</td><td class="py-2 pr-4">{{ $d['nama'] }}</td><td class="py-2">{{ $d['alasan'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <x-daftar.filter :aksi="route('transaksi.penyusutan.index')" :chip="$chip" placeholderCari="Kode atau nama aset">
        <div class="w-full sm:w-auto">
            <label for="filter-periode" class="label">Tahun</label>
            <select id="filter-periode" name="periode" class="isian w-full sm:min-w-36">
                @foreach ($opsiPeriode as $nilai => $teks)
                    <option value="{{ $nilai }}" @selected($periode === (string) $nilai)>{{ $teks }}</option>
                @endforeach
            </select>
        </div>
        <x-daftar.pilih nama="kategori" label="Kategori" :pilihan="$opsiKategori" />
    </x-daftar.filter>

    <p class="text-sm text-teks-sekunder">
        Total penyusutan tahun <strong class="text-teks">{{ $periode }}</strong>: <strong class="text-teks"><x-uang :nilai="$totalPeriode" /></strong>
    </p>

    <x-daftar.tabel :data="$penyusutan" :keterangan="'Penyusutan tahun '.$periode">
        <x-slot:kepala>
            <tr>
                <th scope="col" class="px-5 py-3 font-semibold">Aset</th>
                <th scope="col" class="px-5 py-3 font-semibold">Kategori</th>
                <th scope="col" class="px-5 py-3 text-right font-semibold">Penyusutan</th>
                <th scope="col" class="px-5 py-3 text-right font-semibold">Akumulasi</th>
                <th scope="col" class="px-5 py-3 text-right font-semibold">Nilai buku</th>
                <th scope="col" class="px-5 py-3 font-semibold">Jurnal</th>
            </tr>
        </x-slot:kepala>

        @foreach ($penyusutan as $p)
            <tr>
                <td class="px-5 py-3"><a href="{{ route('master.aset.show', $p->aset) }}" class="tautan">{{ $p->aset->kode }}</a> – {{ $p->aset->nama }}</td>
                <td class="px-5 py-3">{{ $p->aset->kategori->nama }}</td>
                <td class="px-5 py-3 text-right"><x-uang :nilai="$p->nilai" /></td>
                <td class="px-5 py-3 text-right"><x-uang :nilai="$p->akumulasi_sesudah" /></td>
                <td class="px-5 py-3 text-right"><x-uang :nilai="$p->nilai_buku_sesudah" /></td>
                <td class="px-5 py-3">
                    @if ($p->jurnal)<a href="{{ route('jurnal.show', $p->jurnal) }}" class="tautan">{{ $p->jurnal->nomor }}</a>@else — @endif
                    @if ($p->jumlah_baris > 1)<span class="block text-xs text-teks-redup">gabungan {{ $p->jumlah_baris }} jurnal</span>@endif
                </td>
            </tr>
        @endforeach

        <x-slot:kosong>
            <x-daftar.kosong :judul="'Belum ada penyusutan tahun '.$periode"
                             pesan="Penyusutan berjalan otomatis setiap Januari untuk tahun sebelumnya, atau jalankan manual di atas. Pastikan aset dan akun beban penyusutan & akumulasi pada kategori sudah diatur."
                             :difilter="$difilter" :aturUlang="route('transaksi.penyusutan.index', ['periode' => $periode])" ikon="arrow-trending-down" />
        </x-slot:kosong>
    </x-daftar.tabel>
</x-layouts.app>
