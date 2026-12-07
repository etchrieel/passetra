@php $baru = ! $pengadaan->exists; @endphp

<x-layouts.app :judul="$baru ? 'Catat pengajuan pengadaan' : 'Ubah pengajuan '.$pengadaan->nomor"
               deskripsi="Lengkapi informasi dan daftar barang, lalu ajukan untuk diverifikasi."
               :remah="[['label' => 'Pengadaan', 'url' => route('transaksi.pengadaan.index')], ['label' => $baru ? 'Catat pengajuan' : 'Ubah']]">
    <livewire:form-pengadaan :pengadaan="$pengadaan" />
</x-layouts.app>
