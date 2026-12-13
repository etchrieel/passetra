@php $baru = ! $ruangan->exists; @endphp

<x-layouts.app :judul="$baru ? 'Tambah ruangan' : 'Ubah ruangan'"
               :remah="[['label' => 'Master data'], ['label' => 'Ruangan', 'url' => route('master.ruangan.index')], ['label' => $baru ? 'Tambah' : 'Ubah']]">
    <form method="POST" action="{{ $baru ? route('master.ruangan.store') : route('master.ruangan.update', $ruangan) }}" novalidate>
        @csrf
        @unless ($baru) @method('PUT') @endunless

        <x-kartu judul="Data ruangan">
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <x-isian.teks nama="kode" label="Kode ruangan" :nilai="$ruangan->kode" wajib
                              petunjuk="Sesuai label di pintu ruangan, tidak boleh sama dengan ruangan lain, maksimal 30 karakter. Contoh: R-101." />
                <x-isian.teks nama="nama" label="Nama ruangan" :nilai="$ruangan->nama" wajib />
                <x-isian.teks nama="gedung" label="Gedung" wajib :nilai="$ruangan->gedung" />
                <x-isian.teks nama="lantai" label="Lantai" wajib :nilai="$ruangan->lantai" />
                <x-isian.teks nama="penanggung_jawab" label="Penanggung jawab" wajib class="md:col-span-2" :nilai="$ruangan->penanggung_jawab" petunjuk="Teks bebas, mis. nama wali kelas atau kepala laboratorium." />
                <x-isian.area nama="keterangan" label="Keterangan" :nilai="$ruangan->keterangan" />
                <x-isian.centang nama="aktif" label="Ruangan aktif" :nilai="$ruangan->aktif ?? true" />
            </div>
        </x-kartu>

        <x-aksi-form class="mt-6" label="Simpan" :batal="route('master.ruangan.index')" />
    </form>
</x-layouts.app>
