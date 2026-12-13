@php $baru = ! $akun->exists; @endphp

<x-layouts.app :judul="$baru ? 'Tambah akun' : 'Ubah akun '.$akun->kode"
               :remah="[['label' => 'Master data'], ['label' => 'Akun (COA)', 'url' => route('master.akun.index')], ['label' => $baru ? 'Tambah' : 'Ubah']]">
    <form method="POST" action="{{ $baru ? route('master.akun.store') : route('master.akun.update', $akun) }}" novalidate>
        @csrf
        @unless ($baru) @method('PUT') @endunless

        <x-kartu judul="Data akun">
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <x-isian.teks nama="kode" label="Kode akun" :nilai="$akun->kode" wajib petunjuk="Sesuai bagan akun sekolah: angka dipisah tanda hubung, tanpa spasi/huruf, maksimal 30 karakter. Contoh: 1-1300." maxlength="30" inputmode="numeric" pattern="[0-9]+(-[0-9]+)*" />
                <x-isian.teks nama="nama" label="Nama akun" :nilai="$akun->nama" wajib />
                <x-isian.pilihan nama="tipe" label="Tipe akun" :pilihan="\App\Enums\TipeAkun::pilihan()" :nilai="$akun->tipe" wajib />
                <x-isian.pilihan nama="saldo_normal" label="Saldo normal" :pilihan="\App\Enums\SaldoNormal::pilihan()" :nilai="$akun->saldo_normal"
                                 kosong="— Ikuti tipe akun —"
                                 petunjuk="Kosongkan agar mengikuti tipe. Pilih Kredit untuk akun akumulasi penyusutan." />
                <x-isian.area nama="keterangan" label="Keterangan" :nilai="$akun->keterangan" class="md:col-span-2" />
                <x-isian.centang nama="aktif" label="Akun aktif" :nilai="$akun->aktif ?? true"
                                 petunjuk="Akun nonaktif tidak muncul di pilihan kategori aset dan sumber dana." />
            </div>
        </x-kartu>

        <x-aksi-form class="mt-6" label="Simpan" :batal="route('master.akun.index')" />
    </form>
</x-layouts.app>
