{{-- Tombol Cetak (kepala halaman laporan) dengan dua pilihan: PDF dan Excel (prototipe S9). --}}
@can('laporan.cetak')
    <div x-data="{ buka: false }" class="relative" @keydown.escape.window="buka = false" @click.outside="buka = false">
        <button type="button" class="tombol-utama" @click="buka = !buka" :aria-expanded="buka.toString()" aria-controls="menu-cetak" aria-haspopup="true">
            <x-ikon nama="printer" class="h-5 w-5" /> Cetak <x-ikon nama="chevron-down" class="h-4 w-4" />
        </button>
        <div id="menu-cetak" x-show="buka" x-cloak class="absolute left-0 z-30 mt-2 w-64 max-w-[calc(100vw-2rem)] rounded-2xl border border-garis bg-permukaan p-2 shadow-xl sm:left-auto sm:right-0">
            <p class="px-3 pb-1 pt-1 text-[11px] font-semibold tracking-wider text-teks-redup">CETAK SEBAGAI</p>
            <a href="{{ request()->fullUrlWithQuery(['format' => 'pdf']) }}" class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2 hover:bg-latar">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-bahaya-latar text-[10px] font-bold text-bahaya">PDF</span>
                <span><span class="block text-sm font-semibold">PDF</span><span class="block text-xs text-teks-redup">Siap dicetak, kertas A4 potret</span></span>
            </a>
            <a href="{{ request()->fullUrlWithQuery(['format' => 'excel']) }}" class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2 hover:bg-latar">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-berhasil-latar text-[10px] font-bold text-berhasil">XLSX</span>
                <span><span class="block text-sm font-semibold">Excel (.xlsx)</span><span class="block text-xs text-teks-redup">Data tabel bisa diolah lagi</span></span>
            </a>
        </div>
    </div>
@endcan
