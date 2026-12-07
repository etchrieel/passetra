@php
    $aset = $penghapusan->aset;
    $rekomendasi = $penghapusan->rekomendasi ?? $aset->rekomendasiTerakhir;
@endphp

<x-layouts.app :judul="'Penghapusan '.$penghapusan->nomor"
               :remah="[['label' => 'Transaksi'], ['label' => 'Penghapusan', 'url' => route('transaksi.penghapusan.index')], ['label' => $penghapusan->nomor]]">
    <x-slot:aksi>
        <x-status :tampilan="$penghapusan->status" class="text-sm" />
        @can('update', $penghapusan)
            <a href="{{ route('transaksi.penghapusan.edit', $penghapusan) }}" class="tombol-sekunder">Ubah</a>
        @endcan
        @can('delete', $penghapusan)
            <x-tombol-konfirmasi :aksi="route('transaksi.penghapusan.destroy', $penghapusan)" metode="DELETE" varian="bahaya" label="Batalkan usulan"
                                 :pesan="'Batalkan usulan '.$penghapusan->nomor.'?'" />
        @endcan
    </x-slot:aksi>

    @if (auth()->user()->can('setujui', $penghapusan) || auth()->user()->can('tolak', $penghapusan))
        <x-kartu judul="Keputusan Kepala Sekolah" keterangan="Skor AI hanya saran. Bila disetujui, aset berstatus Dihapus dan jurnal penghapusan dibentuk otomatis.">
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                @can('setujui', $penghapusan)
                    <form method="POST" action="{{ route('transaksi.penghapusan.setujui', $penghapusan) }}" novalidate class="space-y-4"
                          x-data @submit.prevent="$dispatch('konfirmasi', { pesan: 'Setujui penghapusan aset {{ $aset->kode }}? Tindakan ini tidak dapat dibatalkan.', form: $el })">
                        @csrf
                        <x-isian.teks nama="tanggal_penghapusan" label="Tanggal penghapusan" tipe="date" :nilai="now()->toDateString()" wajib />
                        <x-isian.area nama="catatan_keputusan" label="Catatan keputusan" />
                        <div class="rounded-md bg-latar p-3 text-sm">
                            <p class="font-semibold">Nilai yang akan dihapus (per hari ini)</p>
                            <p>Perolehan <x-uang :nilai="$aset->nilai_perolehan" /> · Akumulasi <x-uang :nilai="$aset->akumulasiPenyusutan()" /> · Nilai buku <x-uang :nilai="$aset->nilaiBuku()" /></p>
                        </div>
                        <button type="submit" class="tombol-utama"><x-ikon nama="check-circle" class="h-5 w-5" /> Setujui penghapusan</button>
                    </form>
                @endcan
                @can('tolak', $penghapusan)
                    <div>
                        <x-form-tolak :aksi="route('transaksi.penghapusan.tolak', $penghapusan)" judul="Catatan penolakan" />
                    </div>
                @endcan
            </div>
        </x-kartu>
    @endif

    <x-kartu judul="Data usulan">
        <x-rincian :data="[
            'Tanggal usul' => $penghapusan->tanggal_usul->format('d-m-Y'),
            'Diusulkan oleh' => $penghapusan->diusulkanOleh?->name,
            'Diputuskan' => $penghapusan->disetujui_at
                ? 'Disetujui '.$penghapusan->disetujuiOleh?->name.' · '.$penghapusan->disetujui_at->format('d-m-Y')
                : ($penghapusan->ditolak_at ? 'Ditolak '.$penghapusan->ditolakOleh?->name.' · '.$penghapusan->ditolak_at->format('d-m-Y') : null),
            'Tanggal penghapusan' => $penghapusan->tanggal_penghapusan?->format('d-m-Y'),
        ]">
            <x-rincian-item label="Aset">
                <a href="{{ route('master.aset.show', $aset) }}" class="tautan">{{ $aset->kode }} – {{ $aset->nama }}</a>
            </x-rincian-item>
            <x-rincian-item label="Status aset"><x-status :tampilan="$aset->status" /></x-rincian-item>
            @if ($penghapusan->nilai_perolehan !== null)
                <x-rincian-item label="Nilai perolehan"><x-uang :nilai="$penghapusan->nilai_perolehan" /></x-rincian-item>
                <x-rincian-item label="Akumulasi penyusutan"><x-uang :nilai="$penghapusan->akumulasi_penyusutan" /></x-rincian-item>
                <x-rincian-item label="Nilai buku dihapus"><x-uang :nilai="$penghapusan->nilai_buku" /></x-rincian-item>
            @endif
        </x-rincian>
        <p class="mt-4 text-sm"><span class="text-teks-sekunder">Alasan:</span> {{ $penghapusan->alasan }}</p>
        @if ($penghapusan->catatan_keputusan)
            <p class="mt-1 text-sm"><span class="text-teks-sekunder">Catatan keputusan:</span> {{ $penghapusan->catatan_keputusan }}</p>
        @endif
    </x-kartu>

    <x-kartu judul="Rekomendasi (dibantu AI)">
        @if ($rekomendasi)
            <x-rincian-skor :rekomendasi="$rekomendasi" />
        @else
            <p class="text-sm text-teks-sekunder">Usulan ini tidak dilengkapi skor rekomendasi.</p>
        @endif
    </x-kartu>

    @if ($penghapusan->jurnal)
        <x-kartu :judul="'Jurnal '.$penghapusan->jurnal->nomor">
            <x-slot:aksi><a href="{{ route('jurnal.show', $penghapusan->jurnal) }}" class="tautan">Buka jurnal</a></x-slot:aksi>
            <x-jurnal-tabel :baris="$penghapusan->jurnal->detail" />
        </x-kartu>
    @endif
</x-layouts.app>
