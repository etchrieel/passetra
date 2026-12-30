@php
    $belumLengkap = collect($langkahAwal)->contains(fn ($l) => ! $l[4]);
    $nadaTile = fn ($nada) => match ($nada) {
        'bahaya' => 'bg-bahaya-latar text-bahaya',
        'peringatan' => 'bg-peringatan-latar text-peringatan',
        'informasi' => 'bg-informasi-latar text-informasi',
        'berhasil' => 'bg-berhasil-latar text-berhasil',
        default => 'bg-netral-latar text-netral',
    };
@endphp

<x-layouts.app judul="Dashboard" judul-tersembunyi>
    {{-- ================= Banner sapaan ================= --}}
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-aksi to-aksi-tekan px-5 py-5 text-white sm:px-7 sm:py-6">
        <span class="pointer-events-none absolute -right-10 -top-16 h-56 w-56 rounded-full bg-white/10" aria-hidden="true"></span>
        <span class="pointer-events-none absolute -bottom-20 right-32 h-40 w-40 rounded-full bg-white/5" aria-hidden="true"></span>
        <div class="relative flex flex-wrap items-center justify-between gap-4 sm:gap-5">
            <div>
                <p class="flex items-center gap-1.5 text-xs text-white/90"><x-ikon nama="calendar" class="h-4 w-4" /> {{ $tanggal }}</p>
                <h2 class="mt-1 text-xl font-bold sm:text-2xl">{{ $sapaan }}, {{ $namaDepan }}</h2>
                <p class="mt-1 max-w-xl text-sm text-white/90">
                    @if ($jumlahTugas > 0)
                        Ada <strong class="text-white">{{ $jumlahTugas }} pekerjaan</strong> yang menunggu tindak lanjut hari ini. Mulai dari yang paling mendesak di bawah.
                    @else
                        Tidak ada pekerjaan yang menunggu. Semua transaksi sudah ditindaklanjuti.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                @can('create', \App\Models\Peminjaman::class)
                    <a href="{{ route('transaksi.peminjaman.create') }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-white px-4 text-sm font-semibold text-aksi hover:bg-sorot">
                        <x-ikon nama="plus" class="h-4 w-4" /> Catat peminjaman
                    </a>
                @endcan
                @can('create', \App\Models\Pengadaan::class)
                    <a href="{{ route('transaksi.pengadaan.create') }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-white/70 px-4 text-sm font-semibold text-white hover:bg-white/10">
                        <x-ikon nama="shopping-cart" class="h-4 w-4" /> Catat pengadaan
                    </a>
                @endcan
                @can('create', \App\Models\Perbaikan::class)
                    <a href="{{ route('transaksi.perbaikan.create') }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-white/70 px-4 text-sm font-semibold text-white hover:bg-white/10">
                        <x-ikon nama="wrench" class="h-4 w-4" /> Laporkan kerusakan
                    </a>
                @endcan
                @can('laporan.lihat')
                    @cannot('create', \App\Models\Pengadaan::class)
                        <a href="{{ route('laporan.manajemen-aset') }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-white px-4 text-sm font-semibold text-aksi hover:bg-sorot">
                            <x-ikon nama="document-chart-bar" class="h-4 w-4" /> Laporan manajemen aset
                        </a>
                    @endcannot
                @endcan
            </div>
        </div>
    </section>

    @if ($belumLengkap)
        <x-kartu judul="Langkah pengisian data awal" ikon="clipboard-document-check" keterangan="Sistem dimulai tanpa data. Lengkapi master data berikut secara berurutan sebelum mencatat transaksi.">
            <ol class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($langkahAwal as $i => [$judul, $pesan, $route, $izin, $selesai])
                    <li class="flex items-start gap-3 rounded-xl border border-garis p-3">
                        <span class="angka flex h-8 w-8 shrink-0 items-center justify-center rounded-full font-bold {{ $selesai ? 'bg-berhasil-latar text-berhasil' : 'bg-aksi-lembut text-aksi' }}">
                            @if ($selesai)<x-ikon nama="check" class="h-4 w-4" />@else{{ $i + 1 }}@endif
                        </span>
                        <div class="flex-1">
                            <p class="text-sm font-semibold">{{ $judul }} <span class="sr-only">{{ $selesai ? '(sudah diisi)' : '(belum diisi)' }}</span></p>
                            <p class="text-xs text-teks-sekunder">{{ $pesan }}</p>
                        </div>
                        @can($izin)
                            <a href="{{ route($route) }}" class="tombol-teks text-sm">{{ $selesai ? 'Lihat' : 'Isi' }}<span class="sr-only"> {{ $judul }}</span></a>
                        @endcan
                    </li>
                @endforeach
            </ol>
        </x-kartu>
    @endif

    {{-- ================= Kartu statistik ================= --}}
    <section aria-label="Ringkasan aset" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
        @php
            $kartuStat = [
                ['Total aset', $stat['aktif'], 'cube', 'bg-aksi-lembut text-aksi', ['label' => str_replace('.', ',', $stat['persenSiap']).'%', 'ikon' => 'check-circle', 'nada' => 'berhasil'], $stat['siap'].' siap dipakai', route('master.aset.index')],
                ['Sedang dipinjam', $stat['dipinjam'], 'arrows-right-left', 'bg-informasi-latar text-informasi',
                    $stat['terlambat'] > 0 ? ['label' => 'Terlambat', 'ikon' => 'exclamation-triangle', 'nada' => 'bahaya'] : null,
                    $stat['terlambat'] > 0 ? $stat['terlambat'].' peminjaman terlambat dikembalikan' : 'Tidak ada yang terlambat', route('master.aset.index', ['status' => 'dipinjam'])],
                ['Dalam perbaikan', $stat['perbaikan'], 'wrench', 'bg-peringatan-latar text-peringatan',
                    $stat['perbaikanLama'] > 0 ? ['label' => 'Perlu dicek', 'ikon' => 'clock', 'nada' => 'peringatan'] : null,
                    $stat['perbaikanLama'] > 0 ? $stat['perbaikanLama'].' lebih dari 14 hari' : 'Semua masih dalam batas waktu', route('master.aset.index', ['status' => 'perbaikan'])],
                ['Rusak berat', $stat['rusakBerat'], 'archive-box-x-mark', 'bg-netral-latar text-netral', ['label' => 'AI', 'ikon' => 'sparkles', 'nada' => 'peringatan'],
                    $stat['disarankanDihapus'].' direkomendasikan dihapus', route('transaksi.penghapusan.rekomendasi')],
            ];
        @endphp
        @foreach ($kartuStat as [$judul, $nilai, $ikon, $warnaIkon, $chip, $sub, $url])
            <article class="kartu flex flex-col p-5">
                <div class="flex items-start justify-between">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $warnaIkon }}"><x-ikon :nama="$ikon" class="h-5 w-5" /></span>
                    @if ($chip)<x-status :tampilan="$chip" />@endif
                </div>
                <h3 class="mt-3 text-sm text-teks-sekunder">{{ $judul }}</h3>
                <p class="mt-0.5"><span class="angka text-3xl font-bold">{{ number_format($nilai, 0, ',', '.') }}</span> <span class="text-sm text-teks-sekunder">unit</span></p>
                <p class="mt-1 text-xs text-teks-redup">{{ $sub }}</p>
                <a href="{{ $url }}" class="mt-3 inline-flex min-h-8 items-center gap-1 text-xs font-semibold text-aksi hover:underline">
                    Lihat rincian<span class="sr-only"> {{ mb_strtolower($judul) }}</span> <x-ikon nama="chevron-right" class="h-3.5 w-3.5" />
                </a>
            </article>
        @endforeach
    </section>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-5">
        {{-- ================= Perlu tindakan ================= --}}
        <section class="kartu xl:col-span-3" aria-labelledby="judul-tindakan">
            <div class="flex items-start justify-between gap-3 px-5 pb-3 pt-5">
                <div>
                    <h2 id="judul-tindakan" class="text-base font-bold">Perlu tindakan</h2>
                    <p class="text-xs text-teks-redup">Diurutkan dari yang paling mendesak</p>
                </div>
                @if ($jumlahTugas > 0)
                    <x-status :tampilan="['label' => $jumlahTugas.' pekerjaan', 'ikon' => 'exclamation-triangle', 'nada' => 'bahaya']" />
                @endif
            </div>
            @if ($tugas === [])
                <p class="flex items-center gap-2 border-t border-garis px-5 py-6 text-sm text-berhasil"><x-ikon nama="check-circle" class="h-5 w-5" /> Tidak ada pekerjaan yang menunggu.</p>
            @else
                <ul class="divide-y divide-garis border-t border-garis">
                    @foreach (collect($tugas)->sortByDesc('mendesak')->values() as $i => $t)
                        <li class="flex flex-wrap items-center gap-3 px-4 py-3.5 sm:flex-nowrap sm:gap-4 sm:px-5">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $nadaTile($t['nada']) }}"><x-ikon :nama="$t['ikon']" class="h-5 w-5" /></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold"><span class="angka">{{ $t['jumlah'] }}</span> {{ $t['label'] }}</p>
                                @if ($t['keterangan'])<p class="truncate text-xs text-teks-redup">{{ $t['keterangan'] }}</p>@endif
                            </div>
                            <a href="{{ $t['url'] }}" class="{{ $i === 0 ? 'tombol-utama' : ($t['nada'] === 'bahaya' ? 'tombol-bahaya' : 'tombol-sekunder') }} shrink-0 sm:w-24">
                                {{ $t['tombol'] }}<span class="sr-only">: {{ $t['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- ================= Kondisi aset (donat) ================= --}}
        <x-kartu judul="Kondisi aset" :keterangan="'Per '.now()->translatedFormat('d F Y')" class="xl:col-span-2">
            @if ($stat['aktif'] === 0)
                <p class="py-8 text-center text-sm text-teks-sekunder">Belum ada aset. Grafik tampil setelah aset dicatat.</p>
            @else
                <x-grafik.donat :bagian="$kondisi" :tengah="str_replace('.', ',', $stat['persenSiap']).'%'" bawahTengah="siap dipakai"
                                :judul="'Kondisi aset: '.$kondisi->map(fn ($k) => $k['label'].' '.$k['jumlah'])->implode(', ')" />
                <ul class="mt-4 space-y-2 text-sm">
                    @foreach ($kondisi as $k)
                        <li>
                            <a href="{{ route('master.aset.index', ['status' => $k['status']->value]) }}" class="flex min-h-8 items-center gap-2 rounded-md hover:bg-latar">
                                <span class="h-2.5 w-2.5 rounded-sm" style="background: {{ $k['warna'] }}" aria-hidden="true"></span>
                                <span class="flex-1">{{ $k['label'] }}</span>
                                <span class="angka w-12 text-right font-bold">{{ $k['jumlah'] }}</span>
                                <span class="angka w-14 text-right text-teks-redup">{{ str_replace('.', ',', $k['persen']) }}%</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-kartu>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-5">
        {{-- ================= Peminjaman per bulan ================= --}}
        <x-kartu judul="Peminjaman per bulan" :keterangan="$bulan->first()['periode'].' – '.$bulan->last()['periode'].' (bulan berjalan sampai hari ini)'" class="xl:col-span-3">
            <x-slot:aksi>
                @can('laporan.lihat')
                    <a href="{{ route('laporan.manajemen-aset') }}" class="inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-teks-sekunder hover:text-aksi">Laporan lengkap <x-ikon nama="chevron-right" class="h-4 w-4" /></a>
                @endcan
            </x-slot:aksi>
            <x-grafik.batang :data="$bulan" judul="Jumlah peminjaman per bulan" satuan="peminjaman" />
        </x-kartu>

        {{-- ================= Jatuh tempo ================= --}}
        <x-kartu judul="Jatuh tempo pengembalian" keterangan="Terlambat dan tujuh hari ke depan" class="xl:col-span-2">
            @if ($jatuhTempo->isEmpty())
                <p class="flex items-center gap-2 text-sm text-berhasil"><x-ikon nama="check-circle" class="h-5 w-5" /> Tidak ada pengembalian dalam 7 hari ke depan.</p>
            @else
                <ul class="-my-2 divide-y divide-garis">
                    @foreach ($jatuhTempo as $p)
                        <li>
                            <a href="{{ route('transaksi.peminjaman.show', $p) }}" class="flex flex-wrap items-start justify-between gap-2 py-2.5 hover:text-aksi sm:flex-nowrap sm:gap-3">
                                <div class="flex min-w-0 flex-1 items-start gap-3">
                                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $p->sedangTerlambat() ? 'bg-bahaya' : 'bg-informasi' }}" aria-hidden="true"></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-semibold">{{ $p->aset->first()?->nama }}@if ($p->aset->count() > 1) ×{{ $p->aset->count() }}@endif</span>
                                        <span class="block text-xs text-teks-redup"><span class="kode text-[11px]">{{ $p->nomor }}</span> · {{ $p->peminjam->nama }} · {{ $p->peminjam->jenis->label() }}</span>
                                    </span>
                                </div>
                                @if ($p->sedangTerlambat())
                                    <x-status :tampilan="['label' => 'Terlambat '.$p->hariTerlambat().' hari', 'ikon' => 'exclamation-triangle', 'nada' => 'bahaya']" />
                                @else
                                    <x-status :tampilan="['label' => $p->tanggal_jatuh_tempo->isToday() ? 'Hari ini' : $p->tanggal_jatuh_tempo->translatedFormat('l, d M'), 'ikon' => 'calendar', 'nada' => 'informasi']" />
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-kartu>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-5">
        {{-- ================= Saldo sumber dana ================= --}}
        <x-kartu judul="Saldo sumber dana" keterangan="Saldo tercatat · dipakai untuk mengecek pengajuan pengadaan" class="xl:col-span-2">
            @forelse ($sumberDana as $sd)
                @php $persen = $sd['saldo'] > 0 ? min(100, round($sd['terikat'] / $sd['saldo'] * 100, 1)) : 0; @endphp
                <div class="border-b border-garis py-3 first:pt-0 last:border-0 last:pb-0">
                    <div class="flex items-baseline justify-between gap-2">
                        <p class="text-sm font-semibold">{{ $sd['nama'] }}</p>
                        <p class="text-lg font-bold"><x-uang :nilai="$sd['saldo']" :sen="false" /></p>
                    </div>
                    <div class="mt-2 h-2 rounded-full bg-netral-latar" aria-hidden="true">
                        <div class="h-2 rounded-full bg-aksi" style="width: {{ $persen }}%"></div>
                    </div>
                    <p class="mt-1.5 flex flex-wrap justify-between gap-1 text-xs text-teks-redup">
                        <span>{{ $sd['jumlah_pengadaan'] }} pengadaan berjalan <x-uang :nilai="$sd['terikat']" :sen="false" /></span>
                        <span>{{ str_replace('.', ',', $persen) }}% terikat</span>
                    </p>
                </div>
            @empty
                <p class="text-sm text-teks-sekunder">Belum ada sumber dana. Tambahkan di Master data → Sumber dana.</p>
            @endforelse
        </x-kartu>

        {{-- ================= Jurnal terbaru ================= --}}
        <section class="kartu overflow-hidden xl:col-span-3" aria-labelledby="judul-jurnal">
            <div class="flex flex-wrap items-start justify-between gap-3 px-4 pb-3 pt-4 sm:px-5 sm:pt-5">
                <div class="flex items-start gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-aksi-lembut text-aksi"><x-ikon nama="bolt" class="h-5 w-5" /></span>
                    <div>
                        <h2 id="judul-jurnal" class="text-base font-bold">Jurnal otomatis terbaru</h2>
                        <p class="text-xs text-teks-redup">Terbentuk sendiri dari transaksi
                            @if ($jurnalDraf > 0) · <a href="{{ route('jurnal.index', ['status' => 'draf']) }}" class="font-semibold text-peringatan underline">{{ $jurnalDraf }} masih Draf</a>@endif
                            @if ($penyusutanBulanLalu['jumlah'] === 0) · penyusutan tahun {{ $penyusutanBulanLalu['periode'] }} belum dijalankan @endif
                        </p>
                    </div>
                </div>
                @can('laporan.lihat')
                    <a href="{{ route('laporan.jurnal-umum') }}" class="inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-teks-sekunder hover:text-aksi">Jurnal umum <x-ikon nama="chevron-right" class="h-4 w-4" /></a>
                @endcan
            </div>
            @if ($jurnalTerbaru->isEmpty())
                <p class="border-t border-garis px-4 py-6 text-sm text-teks-sekunder sm:px-5">Belum ada jurnal. Jurnal terbentuk otomatis saat pengadaan dibayar, perbaikan berbiaya selesai, penyusutan dijalankan, atau penghapusan disetujui.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <caption class="sr-only">Jurnal otomatis terbaru</caption>
                        <thead class="kepala-tabel border-y border-garis text-left">
                            <tr><th scope="col" class="px-4 py-2.5 sm:px-5">No. jurnal</th><th scope="col" class="px-3 py-2.5">Tanggal</th><th scope="col" class="px-3 py-2.5">Dari transaksi</th><th scope="col" class="px-3 py-2.5 text-right">Nilai (Rp)</th><th scope="col" class="px-4 py-2.5 sm:px-5">Status</th></tr>
                        </thead>
                        <tbody class="divide-y divide-garis">
                            @foreach ($jurnalTerbaru as $j)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-3 sm:px-5"><a href="{{ route('jurnal.show', $j) }}" class="kode hover:text-aksi">{{ $j->nomor }}</a></td>
                                    <td class="whitespace-nowrap px-3 py-3">{{ $j->tanggal->translatedFormat('d M') }}</td>
                                    <td class="whitespace-nowrap px-3 py-3">{{ $j->jenis->label() }} {{ $j->nomor_sumber }}</td>
                                    <td class="angka whitespace-nowrap px-3 py-3 text-right font-semibold">{{ number_format((float) $j->total_debit, 0, ',', '.') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 sm:px-5"><x-status :tampilan="$j->status" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-layouts.app>
