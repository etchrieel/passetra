<x-layouts.app :judul="$aset->kode.' – '.$aset->nama"
               :remah="[['label' => 'Master data'], ['label' => 'Aset', 'url' => route('master.aset.index')], ['label' => $aset->kode]]">
    <x-slot:aksi>
        @can('create', \App\Models\Perbaikan::class)
            @if ($aset->status !== \App\Enums\StatusAset::Dihapus)
                <a href="{{ route('transaksi.perbaikan.create', ['aset' => $aset->id]) }}" class="tombol-sekunder"><x-ikon nama="wrench-screwdriver" class="h-5 w-5" /> Laporkan kerusakan</a>
            @endif
        @endcan
        @can('update', $aset)
            <a href="{{ route('master.aset.edit', $aset) }}" class="tombol-utama">Ubah</a>
        @endcan
        @can('delete', $aset)
            @if ($aset->nilaiBolehDiubah())
                <x-tombol-konfirmasi :aksi="route('master.aset.destroy', $aset)" metode="DELETE" varian="bahaya" label="Hapus dari master"
                                     :pesan="'Hapus aset '.$aset->kode.' dari master data? Gunakan ini hanya untuk data yang salah input.'" />
            @endif
        @endcan
    </x-slot:aksi>

    <x-kartu judul="Data aset">
        <x-rincian :data="[
            'Kategori' => $aset->kategori->nama,
            'Ruangan' => $aset->ruangan?->nama,
            'Merek' => $aset->merek,
            'Nomor seri' => $aset->nomor_seri,
            'Sumber dana' => $aset->sumberDana?->nama,
            'Asal' => $aset->asal->label(),
        ]">
            <x-rincian-item label="Status"><x-status :tampilan="$aset->status" /></x-rincian-item>
            <x-rincian-item label="Kondisi"><x-status :tampilan="$aset->kondisi" /></x-rincian-item>
            @if ($aset->pengadaanDetail)
                <x-rincian-item label="Pengadaan">
                    <a href="{{ route('transaksi.pengadaan.show', $aset->pengadaanDetail->pengadaan_id) }}" class="tautan">{{ $aset->pengadaanDetail->pengadaan->nomor }}</a>
                </x-rincian-item>
            @endif
        </x-rincian>
        @if ($aset->spesifikasi)
            <p class="mt-4 text-sm"><span class="text-teks-sekunder">Spesifikasi:</span> {{ $aset->spesifikasi }}</p>
        @endif
    </x-kartu>

    <x-kartu judul="Nilai aset">
        <x-rincian>
            <x-rincian-item label="Tanggal perolehan">{{ $aset->tanggal_perolehan->format('d-m-Y') }}</x-rincian-item>
            <x-rincian-item label="Nilai perolehan"><x-uang :nilai="$aset->nilai_perolehan" /></x-rincian-item>
            <x-rincian-item label="Nilai residu"><x-uang :nilai="$aset->nilai_residu" /></x-rincian-item>
            @php $kelompokAset = $aset->kelompok_penyusutan ?? \App\Enums\KelompokPenyusutan::dariUmur($aset->umur_ekonomis_bulan); @endphp
            <x-rincian-item label="Kategori penyusutan">{{ $kelompokAset?->label() ?? 'Lainnya' }}</x-rincian-item>
            <x-rincian-item label="Masa manfaat">{{ $aset->umur_ekonomis_bulan > 0 ? str_replace('.', ',', (string) $aset->umurEkonomisTahun()).' tahun' : 'Tidak disusutkan' }}</x-rincian-item>
            <x-rincian-item label="Penyusutan per tahun"><x-uang :nilai="$aset->penyusutanPerTahun()" /></x-rincian-item>
            <x-rincian-item label="Akumulasi penyusutan"><x-uang :nilai="$aset->akumulasiPenyusutan()" /></x-rincian-item>
            <x-rincian-item label="Nilai buku"><x-uang :nilai="$aset->nilaiBuku()" /></x-rincian-item>
            @if ($aset->asal === \App\Enums\AsalAset::SaldoAwal)
                <x-rincian-item label="Akumulasi awal (per {{ $aset->tanggal_saldo_awal?->format('d-m-Y') ?? '—' }})"><x-uang :nilai="$aset->akumulasi_penyusutan_awal" /></x-rincian-item>
            @endif
        </x-rincian>
    </x-kartu>

    @if ($aset->rekomendasiTerakhir)
        <x-kartu judul="Rekomendasi penghapusan terakhir">
            <div class="flex flex-wrap items-center gap-3">
                <x-status :tampilan="$aset->rekomendasiTerakhir->hasil" />
                <span class="font-semibold angka">Skor {{ number_format((float) $aset->rekomendasiTerakhir->skor, 1, ',', '.') }} / 100</span>
                <a href="{{ route('transaksi.penghapusan.rekomendasi', ['cari' => $aset->kode]) }}" class="tautan">Lihat rincian</a>
            </div>
            <p class="mt-2 text-sm text-teks-sekunder">{{ $aset->rekomendasiTerakhir->alasan }}</p>
        </x-kartu>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <x-kartu judul="Riwayat peminjaman">
            @forelse ($peminjaman as $p)
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-garis py-2 text-sm last:border-0">
                    <div>
                        <a href="{{ route('transaksi.peminjaman.show', $p) }}" class="tautan">{{ $p->nomor }}</a>
                        <span class="text-teks-sekunder">· {{ $p->peminjam->nama }} ({{ $p->peminjam->jenis->label() }}) · {{ $p->tanggal_pinjam->format('d-m-Y') }}</span>
                    </div>
                    <x-status :tampilan="$p->statusTampilan()" />
                </div>
            @empty
                <p class="text-sm text-teks-sekunder">Belum pernah dipinjam.</p>
            @endforelse
        </x-kartu>

        <x-kartu judul="Riwayat perbaikan">
            @forelse ($perbaikan as $p)
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-garis py-2 text-sm last:border-0">
                    <div>
                        <a href="{{ route('transaksi.perbaikan.show', $p) }}" class="tautan">{{ $p->nomor }}</a>
                        <span class="text-teks-sekunder">· {{ $p->tanggal_lapor->format('d-m-Y') }} · <x-uang :nilai="$p->biaya" /></span>
                    </div>
                    <x-status :tampilan="$p->status" />
                </div>
            @empty
                <p class="text-sm text-teks-sekunder">Belum pernah diperbaiki.</p>
            @endforelse
        </x-kartu>
    </div>

    <x-kartu judul="Riwayat penyusutan per tahun">
        @if ($penyusutan->isEmpty())
            <p class="text-sm text-teks-sekunder">Belum ada penyusutan. Penyusutan dimulai tahun {{ $aset->tahunMulaiPenyusutan() }} dan dijurnal setiap 31 Desember.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <caption class="sr-only">Riwayat penyusutan {{ $aset->kode }}</caption>
                    <thead class="border-b border-garis text-left text-teks-sekunder">
                        <tr>
                            <th scope="col" class="py-2 pr-4">Tahun</th>
                            <th scope="col" class="py-2 pr-4 text-right">Penyusutan</th>
                            <th scope="col" class="py-2 pr-4 text-right">Akumulasi</th>
                            <th scope="col" class="py-2 text-right">Nilai buku</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-garis">
                        @foreach ($penyusutan as $p)
                            <tr>
                                <td class="py-2 pr-4 angka">{{ $p['tahun'] }}</td>
                                <td class="py-2 pr-4 text-right"><x-uang :nilai="$p['nilai']" /></td>
                                <td class="py-2 pr-4 text-right"><x-uang :nilai="$p['akumulasi_sesudah']" /></td>
                                <td class="py-2 text-right"><x-uang :nilai="$p['nilai_buku_sesudah']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-kartu>
</x-layouts.app>
