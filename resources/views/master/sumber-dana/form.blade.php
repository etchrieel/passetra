@php $baru = ! $sumberDana->exists; @endphp

<x-layouts.app :judul="$baru ? 'Tambah sumber dana' : 'Ubah sumber dana'"
               :remah="[['label' => 'Master data'], ['label' => 'Sumber dana', 'url' => route('master.sumber-dana.index')], ['label' => $baru ? 'Tambah' : 'Ubah']]">
    <form method="POST" action="{{ $baru ? route('master.sumber-dana.store') : route('master.sumber-dana.update', $sumberDana) }}" novalidate>
        @csrf
        @unless ($baru) @method('PUT') @endunless

        <x-kartu judul="Data sumber dana">
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <x-isian.teks nama="kode" label="Kode" :nilai="$sumberDana->kode" wajib />
                <x-isian.teks nama="nama" label="Nama sumber dana" :nilai="$sumberDana->nama" wajib />
                <x-isian.pilihan nama="akun_bank_id" label="Akun bank/kas" kosong="— Belum diatur —"
                                 :pilihan="$pilihanAkun->pluck('label', 'id')->all()" :nilai="$sumberDana->akun_bank_id"
                                 petunjuk="Dipakai sebagai akun kredit saat pengadaan dibayar dan biaya perbaikan dicatat." />
                <x-isian.teks nama="saldo" label="Saldo" tipe="number" step="0.01" min="0" awalan="Rp" :nilai="$sumberDana->saldo" wajib
                              petunjuk="Diisi dan diperbarui manual oleh Sarpras; tidak dihitung otomatis dari transaksi." />
                <x-isian.area nama="keterangan" label="Keterangan" :nilai="$sumberDana->keterangan" class="md:col-span-2" />
                <x-isian.centang nama="aktif" label="Sumber dana aktif" :nilai="$sumberDana->aktif ?? true" />
            </div>
        </x-kartu>

        <x-aksi-form class="mt-6" label="Simpan" :batal="route('master.sumber-dana.index')" />
    </form>
</x-layouts.app>
