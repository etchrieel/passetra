@php
    $baru = ! $peminjam->exists;
    $jenisAwal = old('jenis', $peminjam->jenis?->value ?? \App\Enums\JenisPeminjam::Siswa->value);
@endphp

<x-layouts.app :judul="$baru ? 'Tambah peminjam' : 'Ubah peminjam'"
               :remah="[['label' => 'Master data'], ['label' => 'Peminjam', 'url' => route('master.peminjam.index')], ['label' => $baru ? 'Tambah' : 'Ubah']]">
    <form method="POST" action="{{ $baru ? route('master.peminjam.store') : route('master.peminjam.update', $peminjam) }}"
          novalidate x-data="{ jenis: @js($jenisAwal) }">
        @csrf
        @unless ($baru) @method('PUT') @endunless

        <x-kartu judul="Data peminjam" keterangan="Peminjam bukan pengguna sistem; Sarpras mencatat peminjaman atas nama mereka.">
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <fieldset class="md:col-span-2">
                    <legend class="label">Jenis peminjam <span class="text-bahaya" aria-hidden="true">*</span><span class="sr-only">(wajib)</span></legend>
                    <div class="flex flex-wrap gap-3">
                        @foreach ($pilihanJenis as $nilai => $teks)
                            <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-md border border-garis-isian px-4"
                                   :class="jenis === @js($nilai) && 'border-aksi bg-sorot'">
                                <input type="radio" name="jenis" value="{{ $nilai }}" x-model="jenis" class="h-5 w-5 accent-aksi">
                                <x-ikon :nama="\App\Enums\JenisPeminjam::from($nilai)->ikon()" class="h-5 w-5" />
                                <span class="font-semibold">{{ $teks }}</span>
                            </label>
                        @endforeach
                    </div>
                    <x-isian.galat kunci="jenis" id="isian-jenis" />
                </fieldset>

                <div>
                    <label for="isian-nomor_induk" class="label">
                        <span x-text="jenis === 'siswa' ? 'NIS/NISN' : 'NIP/NIY'">Nomor induk</span>
                        <span class="text-bahaya" aria-hidden="true">*</span><span class="sr-only">(wajib)</span>
                    </label>
                    <input id="isian-nomor_induk" name="nomor_induk" value="{{ old('nomor_induk', $peminjam->nomor_induk) }}" class="isian" required
                           aria-invalid="{{ $errors->has('nomor_induk') ? 'true' : 'false' }}"
                           @error('nomor_induk') aria-describedby="isian-nomor_induk-galat" @enderror>
                    <x-isian.galat kunci="nomor_induk" id="isian-nomor_induk" />
                </div>
                <x-isian.teks nama="nama" label="Nama lengkap" :nilai="$peminjam->nama" wajib />

                <div x-show="jenis === 'siswa'">
                    <x-isian.teks nama="kelas" label="Kelas" wajib :nilai="$peminjam->kelas" petunjuk="Wajib untuk siswa, mis. X A." />
                </div>
                <div x-show="jenis !== 'siswa'" x-cloak>
                    <x-isian.teks nama="jabatan_atau_unit" label="Jabatan / unit" wajib :nilai="$peminjam->jabatan_atau_unit" petunjuk="Mis. Wali Kelas, Tata Usaha." />
                </div>
                <x-isian.teks nama="no_hp" label="Nomor HP" wajib petunjuk="Angka, spasi, +, atau -. Contoh: 0812 3456 7890." tipe="tel" :nilai="$peminjam->no_hp" />
                <x-isian.area nama="keterangan" label="Keterangan" :nilai="$peminjam->keterangan" />
                <x-isian.centang nama="aktif" label="Peminjam aktif" :nilai="$peminjam->aktif ?? true"
                                 petunjuk="Nonaktifkan siswa yang lulus/pindah atau pegawai yang tidak bertugas lagi." />
            </div>
        </x-kartu>

        <x-aksi-form class="mt-6" label="Simpan" :batal="route('master.peminjam.index')" />
    </form>
</x-layouts.app>
