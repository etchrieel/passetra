<x-layouts.app :judul="$peminjam->nama"
               :remah="[['label' => 'Master data'], ['label' => 'Peminjam', 'url' => route('master.peminjam.index')], ['label' => $peminjam->nama]]">
    <x-slot:aksi>
        @can('create', \App\Models\Peminjaman::class)
            <a href="{{ route('transaksi.peminjaman.create', ['peminjam' => $peminjam->id]) }}" class="tombol-sekunder">Catat peminjaman</a>
        @endcan
        @can('update', $peminjam)
            <a href="{{ route('master.peminjam.edit', $peminjam) }}" class="tombol-utama">Ubah</a>
        @endcan
    </x-slot:aksi>

    <x-kartu judul="Data peminjam">
        <x-rincian :data="[
            $peminjam->jenis->labelNomorInduk() => $peminjam->nomor_induk,
            $peminjam->jenis === \App\Enums\JenisPeminjam::Siswa ? 'Kelas' : 'Jabatan / unit' => $peminjam->keterangan_singkat,
            'Nomor HP' => $peminjam->no_hp,
        ]">
            <x-rincian-item label="Jenis"><x-status :tampilan="$peminjam->jenis" /></x-rincian-item>
            <x-rincian-item label="Status">
                <x-status :tampilan="$peminjam->aktif ? ['label' => 'Aktif', 'ikon' => 'check-circle', 'nada' => 'berhasil'] : ['label' => 'Nonaktif', 'ikon' => 'minus-circle', 'nada' => 'netral']" />
            </x-rincian-item>
        </x-rincian>
    </x-kartu>

    <x-kartu judul="Riwayat peminjaman">
        @if ($riwayat->isEmpty())
            <p class="text-teks-sekunder">Belum pernah meminjam aset.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <caption class="sr-only">Riwayat peminjaman {{ $peminjam->nama }}</caption>
                    <thead class="border-b border-garis text-left text-teks-sekunder">
                        <tr>
                            <th scope="col" class="py-2 pr-4">Nomor</th>
                            <th scope="col" class="py-2 pr-4">Tanggal pinjam</th>
                            <th scope="col" class="py-2 pr-4">Jatuh tempo</th>
                            <th scope="col" class="py-2 pr-4">Aset</th>
                            <th scope="col" class="py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-garis">
                        @foreach ($riwayat as $r)
                            <tr>
                                <td class="py-2 pr-4"><a href="{{ route('transaksi.peminjaman.show', $r) }}" class="tautan">{{ $r->nomor }}</a></td>
                                <td class="py-2 pr-4">{{ $r->tanggal_pinjam->format('d-m-Y') }}</td>
                                <td class="py-2 pr-4">{{ $r->tanggal_jatuh_tempo->format('d-m-Y') }}</td>
                                <td class="py-2 pr-4">{{ $r->aset->pluck('kode')->implode(', ') }}</td>
                                <td class="py-2"><x-status :tampilan="$r->statusTampilan()" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $riwayat->links() }}</div>
        @endif
    </x-kartu>
</x-layouts.app>
