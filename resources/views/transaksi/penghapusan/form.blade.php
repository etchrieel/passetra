@php $baru = ! $penghapusan->exists; @endphp

<x-layouts.app :judul="$baru ? 'Usulkan penghapusan aset' : 'Ubah usulan '.$penghapusan->nomor"
               :remah="[['label' => 'Transaksi'], ['label' => 'Penghapusan', 'url' => route('transaksi.penghapusan.index')], ['label' => $baru ? 'Usulkan' : 'Ubah']]">
    <form method="POST" action="{{ $baru ? route('transaksi.penghapusan.store') : route('transaksi.penghapusan.update', $penghapusan) }}" novalidate class="space-y-6">
        @csrf
        @unless ($baru) @method('PUT') @endunless
        <input type="hidden" name="rekomendasi_penghapusan_id" value="{{ old('rekomendasi_penghapusan_id', $penghapusan->rekomendasi_penghapusan_id) }}">

        <x-kartu judul="Usulan">
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div class="md:col-span-2">
                    @if ($baru)
                        <livewire:pilih-aset nama="aset_id" label="Aset yang diusulkan" :awal="$aset?->id" :status="['tersedia', 'rusak_berat']" />
                        <p class="mt-1 text-sm text-teks-redup">Hanya aset berstatus Tersedia atau Rusak berat yang dapat diusulkan.</p>
                    @else
                        <x-rincian :data="['Aset' => $aset->kode.' – '.$aset->nama]" />
                    @endif
                </div>
                <x-isian.teks nama="tanggal_usul" label="Tanggal usul" tipe="date" :nilai="$penghapusan->tanggal_usul" min="{{ now()->toDateString() }}" wajib />
                <x-isian.area nama="alasan" label="Alasan penghapusan" :nilai="$penghapusan->alasan" wajib class="md:col-span-2" />
            </div>
        </x-kartu>

        @if ($aset?->rekomendasiTerakhir)
            <x-kartu judul="Rekomendasi terlampir" keterangan="Skor terakhir aset ini ikut dilampirkan untuk Kepala Sekolah.">
                <x-rincian-skor :rekomendasi="$aset->rekomendasiTerakhir" />
            </x-kartu>
        @elseif ($aset)
            <p class="rounded-md bg-informasi-latar px-4 py-3 text-sm text-informasi">
                Aset ini belum memiliki skor rekomendasi. Hitung di halaman <a href="{{ route('transaksi.penghapusan.rekomendasi', ['cari' => $aset->kode]) }}" class="font-semibold underline">Rekomendasi</a> agar Kepala Sekolah mendapat bahan pertimbangan.
            </p>
        @endif

        <x-aksi-form :label="$baru ? 'Kirim usulan' : 'Simpan'" ikon="paper-airplane" :batal="$baru ? route('transaksi.penghapusan.index') : route('transaksi.penghapusan.show', $penghapusan)" />
    </form>
</x-layouts.app>
