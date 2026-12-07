@php $baru = ! $peminjaman->exists; @endphp

<x-layouts.app :judul="$baru ? 'Catat peminjaman aset' : 'Ubah peminjaman '.$peminjaman->nomor"
               deskripsi="Satu pengajuan bisa berisi beberapa aset. Tambahkan setiap aset sebagai baris di tabel."
               :remah="[['label' => 'Transaksi'], ['label' => 'Peminjaman', 'url' => route('transaksi.peminjaman.index')], ['label' => $baru ? 'Catat peminjaman' : 'Ubah']]">
    <livewire:form-peminjaman :peminjaman="$peminjaman" :peminjam-awal="request()->integer('peminjam') ?: null" />
</x-layouts.app>
