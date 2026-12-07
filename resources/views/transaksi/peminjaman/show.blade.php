<x-layouts.app :judul="'Peminjaman '.$peminjaman->nomor"
               :remah="[['label' => 'Transaksi'], ['label' => 'Peminjaman', 'url' => route('transaksi.peminjaman.index')], ['label' => $peminjaman->nomor]]">
    <x-slot:aksi>
        <x-status :tampilan="$peminjaman->statusTampilan()" class="text-sm" />
        @can('update', $peminjaman)
            <a href="{{ route('transaksi.peminjaman.edit', $peminjaman) }}" class="tombol-sekunder">Ubah</a>
        @endcan
        @can('delete', $peminjaman)
            <x-tombol-konfirmasi :aksi="route('transaksi.peminjaman.destroy', $peminjaman)" metode="DELETE" varian="bahaya" label="Hapus"
                                 :pesan="'Hapus pengajuan peminjaman '.$peminjaman->nomor.'?'" />
        @endcan
    </x-slot:aksi>

    @if ($peminjaman->sedangTerlambat())
        <p role="alert" class="flex gap-2 rounded-md border border-bahaya bg-bahaya-latar px-4 py-3 text-sm text-bahaya">
            <x-ikon nama="exclamation-triangle" class="h-5 w-5 shrink-0" />
            <span><strong>Terlambat {{ $peminjaman->hariTerlambat() }} hari.</strong> Jatuh tempo {{ $peminjaman->tanggal_jatuh_tempo->translatedFormat('d F Y') }}.
            Hubungi peminjam{{ $peminjaman->peminjam->no_hp ? ' ('.$peminjaman->peminjam->no_hp.')' : '' }}{{ $peminjaman->penanggungJawab ? ' atau guru penanggung jawab '.$peminjaman->penanggungJawab->nama : '' }}.</span>
        </p>
    @endif

    {{-- Tindakan sesuai status --}}
    @if (auth()->user()->can('tolak', $peminjaman) || auth()->user()->can('serahkan', $peminjaman))
        <x-kartu judul="Tindakan">
            <div class="flex flex-wrap items-start gap-3">
                @can('serahkan', $peminjaman)
                    <x-tombol-konfirmasi :aksi="route('transaksi.peminjaman.serahkan', $peminjaman)" label="Serahkan aset ke peminjam" ikon="arrow-right-circle"
                                         :pesan="'Serahkan '.$peminjaman->detail->count().' aset ke '.$peminjaman->peminjam->nama.'? Ketersediaan diperiksa ulang dan status aset menjadi Dipinjam.'" />
                @endcan
                @can('tolak', $peminjaman)
                    <x-form-tolak :aksi="route('transaksi.peminjaman.tolak', $peminjaman)" />
                @endcan
            </div>
            <p class="mt-3 text-sm text-teks-redup">
                Catatan pengendalian: pencatatan dan penyerahan aset sama-sama oleh Sarpras; setiap tindakan tercatat di log aktivitas yang dipantau Kepala Sekolah.
            </p>
        </x-kartu>
    @endif

    <x-kartu judul="Data peminjaman">
        <x-rincian :data="[
            'Peminjam' => $peminjaman->peminjam->nama,
            $peminjaman->peminjam->jenis->labelNomorInduk() => $peminjaman->peminjam->nomor_induk,
            'Kelas / jabatan' => $peminjaman->peminjam->keterangan_singkat,
            'Guru penanggung jawab' => $peminjaman->penanggungJawab?->nama,
            'Tanggal pengajuan' => $peminjaman->tanggal_pengajuan->format('d-m-Y'),
            'Tanggal pinjam' => $peminjaman->tanggal_pinjam->format('d-m-Y'),
            'Jatuh tempo' => $peminjaman->tanggal_jatuh_tempo->format('d-m-Y').' ('.$peminjaman->lamaPinjamHari().' hari)',
            'Dicatat oleh' => $peminjaman->dibuatOleh?->name,
            'Disetujui' => $peminjaman->disetujui_at ? $peminjaman->disetujuiOleh?->name.' · '.$peminjaman->disetujui_at->format('d-m-Y H:i') : null,
            'Diserahkan' => $peminjaman->diserahkan_at?->format('d-m-Y H:i'),
            'Dikembalikan' => $peminjaman->dikembalikan_at?->format('d-m-Y H:i'),
        ]">
            <x-rincian-item label="Jenis peminjam"><x-status :tampilan="$peminjaman->peminjam->jenis" /></x-rincian-item>
        </x-rincian>
        <p class="mt-4 text-sm"><span class="text-teks-sekunder">Keperluan:</span> {{ $peminjaman->keperluan }}</p>
        @if ($peminjaman->alasan_penolakan)
            <p class="mt-1 text-sm text-bahaya"><strong>Alasan penolakan:</strong> {{ $peminjaman->alasan_penolakan }}</p>
        @endif
        @if ($peminjaman->catatan_pengembalian)
            <p class="mt-1 text-sm"><span class="text-teks-sekunder">Catatan pengembalian:</span> {{ $peminjaman->catatan_pengembalian }}</p>
        @endif
    </x-kartu>

    {{-- Daftar aset; saat Dipinjam berubah menjadi formulir pengembalian (kondisi per aset). --}}
    @can('kembalikan', $peminjaman)
        <form method="POST" action="{{ route('transaksi.peminjaman.kembalikan', $peminjaman) }}" novalidate
              x-data @submit.prevent="$dispatch('konfirmasi', { pesan: 'Tandai semua aset sudah dikembalikan?', form: $el })">
            @csrf
    @endcan
    <x-kartu id="pengembalian" :judul="auth()->user()->can('kembalikan', $peminjaman) ? 'Pengembalian aset' : 'Aset yang dipinjam'"
             :keterangan="auth()->user()->can('kembalikan', $peminjaman) ? 'Pengembalian adalah perubahan status, bukan transaksi terpisah. Catat kondisi tiap aset saat kembali.' : null">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <caption class="sr-only">Aset pada peminjaman {{ $peminjaman->nomor }}</caption>
                <thead class="border-b border-garis text-left text-teks-sekunder">
                    <tr>
                        <th scope="col" class="py-2 pr-4">No</th>
                        <th scope="col" class="py-2 pr-4">Kode</th>
                        <th scope="col" class="py-2 pr-4">Nama aset</th>
                        <th scope="col" class="py-2 pr-4">Kategori</th>
                        <th scope="col" class="py-2 pr-4">Kondisi saat pinjam</th>
                        <th scope="col" class="py-2">Kondisi saat kembali</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis">
                    @foreach ($peminjaman->detail as $i => $d)
                        <tr>
                            <td class="py-2 pr-4 angka">{{ $i + 1 }}</td>
                            <td class="py-2 pr-4 font-semibold"><a href="{{ route('master.aset.show', $d->aset) }}" class="tautan">{{ $d->aset->kode }}</a></td>
                            <td class="py-2 pr-4">{{ $d->aset->nama }}</td>
                            <td class="py-2 pr-4">{{ $d->aset->kategori->nama }}</td>
                            <td class="py-2 pr-4">@if ($d->kondisi_saat_pinjam)<x-status :tampilan="$d->kondisi_saat_pinjam" />@else — @endif</td>
                            <td class="py-2">
                                @can('kembalikan', $peminjaman)
                                    <label for="kondisi-{{ $d->id }}" class="sr-only">Kondisi saat kembali {{ $d->aset->kode }}</label>
                                    <select id="kondisi-{{ $d->id }}" name="kondisi[{{ $d->id }}]" class="isian max-w-48">
                                        @foreach (\App\Enums\KondisiAset::pilihan() as $nilai => $teks)
                                            <option value="{{ $nilai }}" @selected(old('kondisi.'.$d->id, $d->kondisi_saat_pinjam?->value ?? 'baik') === $nilai)>{{ $teks }}</option>
                                        @endforeach
                                    </select>
                                    <x-isian.galat :kunci="'kondisi.'.$d->id" :id="'kondisi-'.$d->id" />
                                @else
                                    @if ($d->kondisi_saat_kembali)<x-status :tampilan="$d->kondisi_saat_kembali" />@else — @endif
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @can('kembalikan', $peminjaman)
            <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2">
                <x-isian.area nama="catatan_pengembalian" label="Catatan pengembalian" petunjuk="Opsional, mis. kelengkapan aksesori." />
            </div>
            <p class="mt-2 text-sm text-teks-redup">Aset berkondisi "Rusak berat" saat kembali akan berstatus Rusak berat; lainnya kembali Tersedia.</p>
            <button type="submit" class="tombol-utama mt-4"><x-ikon nama="arrow-uturn-left" class="h-5 w-5" /> Tandai sudah dikembalikan</button>
        @endcan
    </x-kartu>
    @can('kembalikan', $peminjaman)
        </form>
    @endcan
</x-layouts.app>
