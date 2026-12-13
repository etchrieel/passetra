@php $baru = ! $perbaikan->exists; @endphp

<x-layouts.app :judul="$baru ? 'Laporkan kerusakan' : 'Ubah laporan '.$perbaikan->nomor"
               :remah="[['label' => 'Transaksi'], ['label' => 'Perbaikan', 'url' => route('transaksi.perbaikan.index')], ['label' => $baru ? 'Lapor' : 'Ubah']]">
    <form method="POST" action="{{ $baru ? route('transaksi.perbaikan.store') : route('transaksi.perbaikan.update', $perbaikan) }}" novalidate class="space-y-6">
        @csrf
        @unless ($baru) @method('PUT') @endunless

        <x-kartu judul="Laporan kerusakan">
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div class="md:col-span-2">
                    <livewire:pilih-aset nama="aset_id" label="Aset yang rusak" :awal="$perbaikan->aset_id"
                                         :status="['tersedia', 'dipinjam', 'rusak_berat']" />
                </div>
                <x-isian.teks nama="tanggal_lapor" label="Tanggal lapor" tipe="date" :nilai="$perbaikan->tanggal_lapor" wajib />
                <x-isian.teks nama="pelapor" label="Pelapor" wajib :nilai="$perbaikan->pelapor" petunjuk="Teks bebas, mis. nama guru atau siswa yang melapor." />
                <x-isian.area nama="keluhan" label="Keluhan / kerusakan" :nilai="$perbaikan->keluhan" wajib class="md:col-span-2" />
            </div>
        </x-kartu>

        <x-aksi-form label="Simpan laporan" :batal="$baru ? route('transaksi.perbaikan.index') : route('transaksi.perbaikan.show', $perbaikan)" />
    </form>
</x-layouts.app>
