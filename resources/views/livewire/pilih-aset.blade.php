<div>
    @php $id = 'pilih-'.$nama; @endphp
    <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">

    @if ($this->terpilih)
        <p class="label">{{ $label }}</p>
        <div class="flex min-h-11 items-center justify-between gap-3 rounded-md border border-aksi bg-sorot px-3 py-2">
            <div>
                <p class="font-semibold">{{ $this->terpilih->kode }} – {{ $this->terpilih->nama }}</p>
                <p class="flex flex-wrap items-center gap-2 text-sm text-teks-sekunder">
                    {{ $this->terpilih->kategori->nama }} · {{ $this->terpilih->ruangan?->nama ?? 'Tanpa ruangan' }}
                    <x-status :tampilan="$this->terpilih->status" />
                </p>
            </div>
            <button type="button" wire:click="ganti" class="tombol-teks">Ganti</button>
        </div>
    @else
        <label for="{{ $id }}" class="label">{{ $label }} <span class="text-bahaya" aria-hidden="true">*</span></label>
        <input id="{{ $id }}" type="search" wire:model.live.debounce.300ms="cari" class="isian" autocomplete="off"
               placeholder="Ketik minimal 2 huruf kode atau nama aset"
               aria-invalid="{{ $errors->has($nama) ? 'true' : 'false' }}"
               aria-describedby="{{ $id }}-hasil @error($nama) {{ $id }}-galat @enderror">
        <div id="{{ $id }}-hasil" aria-live="polite">
            @if ($this->hasil->isNotEmpty())
                <ul class="mt-1 divide-y divide-garis rounded-md border border-garis-isian bg-permukaan">
                    @foreach ($this->hasil as $a)
                        <li>
                            <button type="button" wire:click="pilih({{ $a->id }})" class="flex min-h-11 w-full items-center justify-between gap-2 px-3 text-left hover:bg-sorot">
                                <span><span class="font-semibold">{{ $a->kode }}</span> – {{ $a->nama }}</span>
                                <x-status :tampilan="$a->status" />
                            </button>
                        </li>
                    @endforeach
                </ul>
            @elseif (mb_strlen(trim($cari)) >= 2)
                <p class="mt-1 text-sm text-teks-sekunder">Aset tidak ditemukan atau statusnya tidak sesuai. Periksa kode/nama di Master data → Aset.</p>
            @endif
        </div>
    @endif
    <x-isian.galat :kunci="$nama" :id="$id" />
</div>
