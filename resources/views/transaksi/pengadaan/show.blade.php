@php
    $s = $pengadaan->status;
    // Pratinjau jurnal sebelum dibayar (penyusun baris yang sama dengan JournalService).
    $pratinjau = $s === \App\Enums\StatusPengadaan::BarangDiterima
        ? collect(app(\App\Services\JournalService::class)->barisPengadaan($pengadaan))->map(fn ($b) => [
            'akun' => $b->akunId ? \App\Models\Akun::find($b->akunId)?->label : null,
            'dibutuhkan' => $b->akunDibutuhkan,
            'keterangan' => $b->keterangan,
            'debit' => $b->debitSen / 100,
            'kredit' => $b->kreditSen / 100,
        ])->all()
        : null;
    $akunKurang = $pratinjau ? collect($pratinjau)->whereNull('akun')->pluck('dibutuhkan')->unique()->all() : [];
@endphp

<x-layouts.app :judul="'Pengadaan '.$pengadaan->nomor"
               :remah="[['label' => 'Transaksi'], ['label' => 'Pengadaan', 'url' => route('transaksi.pengadaan.index')], ['label' => $pengadaan->nomor]]">
    <x-slot:aksi>
        <x-status :tampilan="$s" class="text-sm" />
        @can('update', $pengadaan)
            <a href="{{ route('transaksi.pengadaan.edit', $pengadaan) }}" class="tombol-sekunder">Ubah draf</a>
        @endcan
        @can('delete', $pengadaan)
            <x-tombol-konfirmasi :aksi="route('transaksi.pengadaan.destroy', $pengadaan)" metode="DELETE" varian="bahaya" ikon="trash"
                                 :label="$s === \App\Enums\StatusPengadaan::Draf ? 'Hapus draf' : 'Hapus pengajuan'"
                                 :pesan="$s === \App\Enums\StatusPengadaan::Draf ? 'Hapus draf pengadaan '.$pengadaan->nomor.'?' : 'Hapus pengajuan pengadaan '.$pengadaan->nomor.'? Pengadaan ini belum dikonfirmasi Kepala Sekolah.'" />
        @endcan
        @can('ajukan', $pengadaan)
            <x-tombol-konfirmasi :aksi="route('transaksi.pengadaan.ajukan', $pengadaan)" label="Ajukan ke Kepala Sekolah" ikon="paper-airplane"
                                 :pesan="'Ajukan pengadaan '.$pengadaan->nomor.' senilai '.\App\Support\Uang::format($pengadaan->total).'? Setelah diajukan, isi tidak dapat diubah.'" />
        @endcan
    </x-slot:aksi>

    {{-- Alur status --}}
    <x-kartu judul="Alur status">
        @php
            $alur = [\App\Enums\StatusPengadaan::Draf, \App\Enums\StatusPengadaan::Diajukan, \App\Enums\StatusPengadaan::Disetujui, \App\Enums\StatusPengadaan::BarangDiterima, \App\Enums\StatusPengadaan::SudahDibayar];
            $posisi = array_search($s, $alur, true);
        @endphp
        <ol class="flex flex-wrap items-center gap-2 text-sm">
            @foreach ($alur as $i => $langkah)
                @php $lewat = $posisi !== false && $i <= $posisi; @endphp
                <li class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 {{ $lewat ? 'bg-aksi-lembut font-semibold text-aksi' : 'bg-netral-latar text-teks-sekunder' }}"
                          @if ($langkah === $s) aria-current="step" @endif>
                        <x-ikon :nama="$lewat ? 'check-circle' : $langkah->ikon()" class="h-4 w-4" />
                        {{ $langkah->label() }}
                        @if ($lewat)<span class="sr-only">(sudah)</span>@endif
                    </span>
                    @unless ($loop->last)<x-ikon nama="chevron-right" class="h-4 w-4 text-teks-redup" />@endunless
                </li>
            @endforeach
        </ol>
        @if ($s === \App\Enums\StatusPengadaan::Ditolak)
            <p class="mt-3 rounded-md bg-bahaya-latar px-4 py-3 text-sm text-bahaya">
                <strong>Ditolak</strong> oleh {{ $pengadaan->ditolakOleh?->name ?? '—' }} pada {{ $pengadaan->ditolak_at?->format('d-m-Y H:i') }}.
                Alasan: {{ $pengadaan->alasan_penolakan }}
            </p>
        @endif
    </x-kartu>

    {{-- Keputusan Kepala Sekolah --}}
    @if (auth()->user()->can('setujui', $pengadaan) || auth()->user()->can('tolak', $pengadaan))
        <x-kartu judul="Keputusan Kepala Sekolah" keterangan="Saldo sumber dana diperiksa ulang saat disetujui.">
            <div class="flex flex-wrap items-start gap-3">
                @can('setujui', $pengadaan)
                    <x-tombol-konfirmasi :aksi="route('transaksi.pengadaan.setujui', $pengadaan)" label="Setujui" ikon="check-circle"
                                         :pesan="'Setujui pengadaan '.$pengadaan->nomor.' senilai '.\App\Support\Uang::format($pengadaan->total).'?'" />
                @endcan
                @can('tolak', $pengadaan)
                    <x-form-tolak :aksi="route('transaksi.pengadaan.tolak', $pengadaan)" />
                @endcan
            </div>
        </x-kartu>
    @endif

    <x-kartu judul="Data pengadaan">
        <x-rincian :data="[
            'Tanggal' => $pengadaan->tanggal->format('d-m-Y'),
            'Unit pemohon' => $pengadaan->unit_pemohon,
            'Sumber dana' => $pengadaan->sumberDana->nama,
            'Nama penyedia' => $pengadaan->nama_penyedia,
            'Dicatat oleh' => $pengadaan->dibuatOleh?->name,
            'Disetujui oleh' => $pengadaan->disetujuiOleh ? $pengadaan->disetujuiOleh->name.' ('.$pengadaan->disetujui_at->format('d-m-Y').')' : null,
            'Diterima' => $pengadaan->tanggal_diterima?->format('d-m-Y'),
            'Dibayar' => $pengadaan->tanggal_dibayar ? $pengadaan->tanggal_dibayar->format('d-m-Y').($pengadaan->nomor_bukti_bayar ? ' · '.$pengadaan->nomor_bukti_bayar : '') : null,
        ]">
            <x-rincian-item label="Total"><x-uang :nilai="$pengadaan->total" /></x-rincian-item>
        </x-rincian>
        <p class="mt-4 text-sm"><span class="text-teks-sekunder">Keperluan:</span> {{ $pengadaan->keperluan }}</p>
        @if ($pengadaan->catatan)
            <p class="mt-1 text-sm"><span class="text-teks-sekunder">Catatan:</span> {{ $pengadaan->catatan }}</p>
        @endif
    </x-kartu>

    <x-kartu judul="Baris barang">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <caption class="sr-only">Baris barang pengadaan {{ $pengadaan->nomor }}</caption>
                <thead class="border-b border-garis text-left text-teks-sekunder">
                    <tr>
                        <th scope="col" class="py-2 pr-4">No</th>
                        <th scope="col" class="py-2 pr-4">Barang</th>
                        <th scope="col" class="py-2 pr-4">Kategori</th>
                        <th scope="col" class="py-2 pr-4">Ruangan</th>
                        <th scope="col" class="py-2 pr-4 text-right">Jumlah</th>
                        <th scope="col" class="py-2 pr-4 text-right">Harga satuan</th>
                        <th scope="col" class="py-2 pr-4 text-right">Subtotal</th>
                        <th scope="col" class="py-2">Aset tercatat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis">
                    @foreach ($pengadaan->detail as $i => $d)
                        <tr class="align-top">
                            <td class="py-2 pr-4 angka">{{ $i + 1 }}</td>
                            <td class="py-2 pr-4">
                                <p class="font-semibold">{{ $d->nama_barang }}</p>
                                <p class="text-teks-sekunder">{{ collect([$d->merek, $d->spesifikasi])->filter()->implode(' · ') }}</p>
                            </td>
                            <td class="py-2 pr-4">{{ $d->kategori->nama }}</td>
                            <td class="py-2 pr-4">{{ $d->ruangan?->nama ?? '—' }}</td>
                            <td class="py-2 pr-4 text-right angka">{{ $d->jumlah }}</td>
                            <td class="py-2 pr-4 text-right"><x-uang :nilai="$d->harga_satuan" /></td>
                            <td class="py-2 pr-4 text-right"><x-uang :nilai="$d->subtotal" /></td>
                            <td class="py-2">
                                @forelse ($d->aset as $a)
                                    <a href="{{ route('master.aset.show', $a) }}" class="tautan block">{{ $a->kode }}</a>
                                @empty
                                    <span class="text-teks-redup">Belum diterima</span>
                                @endforelse
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="font-semibold">
                    <tr>
                        <th scope="row" colspan="6" class="py-2 pr-4 text-right">Total</th>
                        <td class="py-2 pr-4 text-right"><x-uang :nilai="$pengadaan->total" /></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-kartu>

    {{-- Penerimaan barang --}}
    @can('terimaBarang', $pengadaan)
        <x-kartu judul="Penerimaan barang" keterangan="Setiap unit akan dicatat sebagai satu aset baru dengan kode otomatis ({{ $pengadaan->detail->sum('jumlah') }} aset).">
            <form method="POST" action="{{ route('transaksi.pengadaan.terima-barang', $pengadaan) }}" novalidate class="space-y-4"
                  x-data @submit.prevent="$dispatch('konfirmasi', { pesan: 'Catat barang diterima? {{ $pengadaan->detail->sum('jumlah') }} aset baru akan dibuat.', form: $el })">
                @csrf
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <caption class="sr-only">Rincian aset yang akan dibuat</caption>
                        <thead class="border-b border-garis text-left text-teks-sekunder">
                            <tr>
                                <th scope="col" class="py-2 pr-4">Barang</th>
                                <th scope="col" class="py-2 pr-4">Kategori (awal kode)</th>
                                <th scope="col" class="py-2 pr-4 text-right">Unit → aset baru</th>
                                <th scope="col" class="py-2 text-right">Nilai per aset</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-garis">
                            @foreach ($pengadaan->detail as $d)
                                <tr>
                                    <td class="py-2 pr-4">{{ $d->nama_barang }}</td>
                                    <td class="py-2 pr-4">{{ $d->kategori->nama }} ({{ $d->kategori->kode }}.…)</td>
                                    <td class="py-2 pr-4 text-right angka">{{ $d->jumlah }}</td>
                                    <td class="py-2 text-right"><x-uang :nilai="$d->harga_satuan" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <x-isian.teks nama="tanggal_diterima" label="Tanggal barang diterima" tipe="date" :nilai="now()->toDateString()" wajib class="max-w-xs" />
                <button type="submit" class="tombol-utama"><x-ikon nama="inbox-arrow-down" class="h-5 w-5" /> Catat barang diterima</button>
            </form>
        </x-kartu>
    @endcan

    {{-- Pembayaran + pratinjau jurnal --}}
    @can('bayar', $pengadaan)
        <x-kartu judul="Pembayaran" keterangan="Saat ditandai Sudah dibayar, jurnal dibentuk otomatis dalam transaksi yang sama.">
            @if ($akunKurang !== [])
                <p role="alert" class="mb-4 flex gap-2 rounded-md bg-bahaya-latar px-4 py-3 text-sm text-bahaya">
                    <x-ikon nama="exclamation-triangle" class="h-5 w-5 shrink-0" />
                    <span>Pembayaran akan ditolak karena {{ implode('; ', $akunKurang) }} belum diatur. Atur akunnya di Master data terlebih dahulu.</span>
                </p>
            @endif
            <h3 class="mb-2 font-semibold">Pratinjau jurnal</h3>
            <x-jurnal-tabel :baris="$pratinjau" keterangan="Pratinjau jurnal pembayaran pengadaan" />
            <form method="POST" action="{{ route('transaksi.pengadaan.bayar', $pengadaan) }}" novalidate class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-3"
                  x-data @submit.prevent="$dispatch('konfirmasi', { pesan: 'Tandai pengadaan sudah dibayar dan bentuk jurnal?', form: $el })">
                @csrf
                <x-isian.teks nama="tanggal_dibayar" label="Tanggal dibayar" tipe="date" :nilai="now()->toDateString()" wajib />
                <x-isian.teks nama="nomor_bukti_bayar" label="Nomor bukti bayar" wajib petunjuk="Nomor kuitansi/nota/bukti transfer, mis. INV/2026/118." />
                <div class="flex items-end">
                    <button type="submit" class="tombol-utama"><x-ikon nama="banknotes" class="h-5 w-5" /> Tandai sudah dibayar</button>
                </div>
            </form>
        </x-kartu>
    @endcan

    @if ($pengadaan->jurnal)
        <x-kartu :judul="'Jurnal '.$pengadaan->jurnal->nomor">
            <x-slot:aksi><a href="{{ route('jurnal.show', $pengadaan->jurnal) }}" class="tautan">Buka jurnal</a></x-slot:aksi>
            <x-jurnal-tabel :baris="$pengadaan->jurnal->detail" />
        </x-kartu>
    @endif
</x-layouts.app>
