@php
    $baru = ! $kategori->exists;
    $opsiAkun = collect($pilihanAkun)->map(fn ($daftar) => $daftar->pluck('label', 'id')->all());
    $petunjukAkun = [
        'akun_aset_id' => 'Pilihan: akun bertipe Aset bersaldo normal Debit. Didebit saat pengadaan dibayar; dikredit saat aset dihapus.',
        'akun_akumulasi_id' => 'Pilihan: akun bertipe Aset bersaldo normal Kredit (kontra aset). Dikredit setiap penyusutan bulanan.',
        'akun_beban_penyusutan_id' => 'Pilihan: akun bertipe Beban. Didebit setiap penyusutan bulanan.',
        'akun_beban_pemeliharaan_id' => 'Pilihan: akun bertipe Beban. Didebit saat biaya perbaikan dicatat. Bila kosong, jurnal perbaikan disimpan sebagai Draf.',
        'akun_kerugian_penghapusan_id' => 'Pilihan: akun bertipe Beban. Didebit sebesar nilai buku saat aset dihapus.',
    ];
@endphp

<x-layouts.app :judul="$baru ? 'Tambah kategori aset' : 'Ubah kategori aset'"
               :remah="[['label' => 'Master data'], ['label' => 'Kategori aset', 'url' => route('master.kategori-aset.index')], ['label' => $baru ? 'Tambah' : 'Ubah']]">
    <form method="POST" action="{{ $baru ? route('master.kategori-aset.store') : route('master.kategori-aset.update', $kategori) }}"
          novalidate class="space-y-6" x-data="{ disusutkan: @js((bool) old('disusutkan', $kategori->disusutkan ?? true)) }">
        @csrf
        @unless ($baru) @method('PUT') @endunless

        <x-kartu judul="Data kategori">
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <x-isian.teks nama="kode" label="Kode kategori" :nilai="$kategori->kode" wajib
                              petunjuk="Huruf/angka tanpa spasi; dipakai di kode aset, mis. ELK → ELK.2026.0001." />
                <x-isian.teks nama="nama" label="Nama kategori" :nilai="$kategori->nama" wajib />
                <div>
                    <p class="label">Penyusutan</p>
                    <input type="hidden" name="disusutkan" value="0">
                    <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border border-garis-isian px-3">
                        <input type="checkbox" name="disusutkan" value="1" x-model="disusutkan" class="h-5 w-5 accent-aksi">
                        <span class="text-sm font-semibold">Kategori ini disusutkan</span>
                    </label>
                    <p class="mt-1 text-xs text-teks-redup">Hilangkan centang untuk aset yang tidak disusutkan, mis. tanah.</p>
                </div>
                <div x-show="disusutkan">
                    <x-isian.teks nama="umur_ekonomis_tahun" label="Umur ekonomis default (tahun)" wajib tipe="number" min="1" max="100" step="1"
                                  :nilai="$kategori->umur_ekonomis_bulan ? (int) round($kategori->umur_ekonomis_bulan / 12) : null"
                                  petunjuk="Dalam tahun, bilangan bulat. Contoh: 4 untuk komputer, 8 untuk AC." />
                </div>
                <x-isian.area nama="keterangan" label="Keterangan" :nilai="$kategori->keterangan" />
                <x-isian.centang nama="aktif" label="Kategori aktif" :nilai="$kategori->aktif ?? true" />
            </div>
        </x-kartu>

        <x-kartu judul="Akun jurnal otomatis" keterangan="Semua boleh dikosongkan saat awal. Jurnal yang membutuhkan akun kosong akan ditolak (atau Draf untuk perbaikan) dengan pesan yang menyebut akun mana yang harus diisi.">
            @if ($opsiAkun->flatten()->isEmpty())
                <p class="rounded-md bg-peringatan-latar px-4 py-3 text-sm text-peringatan">
                    Belum ada akun aktif. Tambahkan akun di <a href="{{ route('master.akun.index') }}" class="font-semibold underline">Master data → Akun (COA)</a> terlebih dahulu.
                </p>
            @endif
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                @foreach (\App\Models\KategoriAset::KOLOM_AKUN as $kolom => $label)
                    <x-isian.pilihan :nama="$kolom" :label="ucfirst($label)" :pilihan="$opsiAkun[$kolom]" :nilai="$kategori->{$kolom}"
                                     kosong="— Belum diatur —" :petunjuk="$petunjukAkun[$kolom]" />
                @endforeach
            </div>
        </x-kartu>

        <x-aksi-form label="Simpan" :batal="route('master.kategori-aset.index')" />
    </form>
</x-layouts.app>
