@php
    $p = $this->perbaikan;
    $kategori = $p->aset->kategori;
    $bebanKurang = $kategori->akun_beban_pemeliharaan_id === null;
    $dana = $this->pilihanSumberDana->firstWhere('id', (int) $sumber_dana_id);
@endphp

<div class="grid grid-cols-1 gap-6 xl:grid-cols-5">
    {{-- ================= Kiri: aset + formulir ================= --}}
    <div class="space-y-6 xl:col-span-3">
        <section class="kartu flex items-start gap-4 p-5" aria-label="Aset yang diperbaiki">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-aksi-lembut text-aksi"><x-ikon nama="cube" class="h-6 w-6" /></span>
            <div class="min-w-0">
                <p class="flex flex-wrap items-center gap-2 font-bold">{{ $p->aset->nama }} <x-status :tampilan="$p->aset->status" /></p>
                <p class="text-xs text-teks-sekunder"><span class="kode text-[11px]">{{ $p->aset->kode }}</span> · {{ $kategori->nama }} · {{ $p->aset->ruangan?->nama ?? 'Tanpa ruangan' }}</p>
                <p class="mt-1 text-sm text-teks-sekunder">Kerusakan dilaporkan: {{ $p->keluhan }}</p>
            </div>
        </section>

        <form method="POST" action="{{ $aksi }}" novalidate class="kartu p-5">
            @csrf
            <h2 class="text-base font-bold">Hasil perbaikan</h2>
            <p class="text-xs text-teks-redup">Isi setelah teknisi selesai bekerja.</p>

            <fieldset class="mt-5">
                <legend class="label">Apakah aset dapat diperbaiki? <span class="text-bahaya" aria-hidden="true">*</span></legend>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <label class="flex cursor-pointer gap-3 rounded-xl border p-4 {{ $hasil_akhir === 'selesai' ? 'border-2 border-aksi bg-sorot' : 'border-garis-isian' }}">
                        <input type="radio" name="hasil_akhir" value="selesai" wire:model.live="hasil_akhir" class="mt-0.5 h-5 w-5 accent-aksi">
                        <span><span class="block text-sm font-semibold">Ya, dapat diperbaiki</span><span class="block text-xs text-teks-sekunder">Kondisi aset kembali Baik dan siap dipinjam.</span></span>
                    </label>
                    <label class="flex cursor-pointer gap-3 rounded-xl border p-4 {{ $hasil_akhir === 'tidak_dapat' ? 'border-2 border-aksi bg-sorot' : 'border-garis-isian' }}">
                        <input type="radio" name="hasil_akhir" value="tidak_dapat" wire:model.live="hasil_akhir" class="mt-0.5 h-5 w-5 accent-aksi">
                        <span><span class="block text-sm font-semibold">Tidak dapat diperbaiki</span><span class="block text-xs text-teks-sekunder">Aset ditandai Rusak berat.</span></span>
                    </label>
                </div>
                <x-isian.galat kunci="hasil_akhir" id="isian-hasil_akhir" />
            </fieldset>

            <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <p class="label">Teknisi / bengkel</p>
                    <p class="isian flex items-center gap-2 bg-latar-tabel"><x-ikon nama="building-storefront" class="h-4 w-4 text-teks-redup" /> {{ $p->nama_teknisi ?? '—' }}</p>
                    <p class="mt-1 text-xs text-teks-redup">Nama teknisi atau bengkel yang memperbaiki.</p>
                </div>
                <div>
                    <label for="isian-tanggal_selesai" class="label">Tanggal selesai <span class="text-bahaya" aria-hidden="true">*</span></label>
                    <input id="isian-tanggal_selesai" type="date" name="tanggal_selesai" wire:model="tanggal_selesai" class="isian" required
                           aria-invalid="{{ $errors->has('tanggal_selesai') ? 'true' : 'false' }}">
                    <x-isian.galat kunci="tanggal_selesai" id="isian-tanggal_selesai" />
                </div>
                <div>
                    <label for="isian-biaya" class="label">Biaya perbaikan <span class="text-bahaya" aria-hidden="true">*</span></label>
                    <div class="flex">
                        <span class="inline-flex min-h-11 items-center rounded-l-lg border border-r-0 border-garis-isian bg-latar-tabel px-3 text-sm text-teks-sekunder">Rp</span>
                        <input id="isian-biaya" type="number" min="0" step="0.01" name="biaya" wire:model.live.debounce.400ms="biaya" class="isian angka rounded-l-none" required
                               aria-invalid="{{ $errors->has('biaya') ? 'true' : 'false' }}" aria-describedby="isian-biaya-petunjuk">
                    </div>
                    <p id="isian-biaya-petunjuk" class="mt-1 text-xs text-teks-redup">Isi 0 bila gratis; jurnal tidak dibuat.</p>
                    <x-isian.galat kunci="biaya" id="isian-biaya" />
                </div>
                <div>
                    <label for="isian-sumber_dana_id" class="label">Dibayar dari @if (is_numeric($biaya) && (float) $biaya > 0)<span class="text-bahaya" aria-hidden="true">*</span>@endif</label>
                    <div class="relative">
                        <select id="isian-sumber_dana_id" name="sumber_dana_id" wire:model.live="sumber_dana_id" class="isian sm:pr-36"
                                aria-invalid="{{ $errors->has('sumber_dana_id') ? 'true' : 'false' }}" @error('sumber_dana_id') aria-describedby="isian-sumber_dana_id-galat" @enderror>
                            <option value="">— Pilih bila ada biaya —</option>
                            @foreach ($this->pilihanSumberDana as $sd)
                                <option value="{{ $sd->id }}">Bank – {{ $sd->nama }}</option>
                            @endforeach
                        </select>
                        @if ($dana)
                            <span class="mt-1.5 inline-block rounded-full bg-berhasil-latar px-2 py-0.5 text-[11px] font-semibold text-berhasil sm:pointer-events-none sm:absolute sm:right-9 sm:top-2.5 sm:mt-0">Saldo <x-uang :nilai="$dana->saldo" :sen="false" /></span>
                        @endif
                    </div>
                    <x-isian.galat kunci="sumber_dana_id" id="isian-sumber_dana_id" />
                </div>
                @if ($hasil_akhir === 'selesai')
                    <div>
                        <label for="isian-kondisi_setelah" class="label">Kondisi setelah perbaikan <span class="text-bahaya" aria-hidden="true">*</span></label>
                        <select id="isian-kondisi_setelah" name="kondisi_setelah" wire:model="kondisi_setelah" class="isian">
                            @foreach ($pilihanKondisi as $nilai => $teks)
                                <option value="{{ $nilai }}">{{ $teks }}</option>
                            @endforeach
                        </select>
                        <x-isian.galat kunci="kondisi_setelah" id="isian-kondisi_setelah" />
                    </div>
                @endif
                <div class="{{ $hasil_akhir === 'selesai' ? '' : 'md:col-span-2' }}">
                    <label for="isian-hasil" class="label">Keterangan hasil / nomor nota</label>
                    <input id="isian-hasil" name="hasil" wire:model="hasil" class="isian" placeholder="Mis. INV/OMB/XI/2026/118 — ganti lensa objektif">
                </div>
            </div>

            @if ($bebanKurang && is_numeric($biaya) && (float) $biaya > 0)
                {{-- Prototipe S14: akun beban kategori belum diatur + cara memperbaiki --}}
                <div role="alert" class="mt-5 rounded-xl border border-bahaya bg-sorot p-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-aksi text-white"><x-ikon nama="exclamation-triangle" class="h-4 w-4" /></span>
                        <div>
                            <p class="font-semibold text-bahaya">Akun beban kategori {{ $kategori->nama }} belum dipilih</p>
                            <p class="text-sm">Kategori {{ $kategori->nama }} belum punya akun beban, jadi biaya <strong><x-uang :nilai="(float) $biaya" :sen="false" /></strong> belum bisa dicatat ke jurnal.
                                Bila tetap disimpan, perbaikan tersimpan dan jurnalnya menjadi <strong>Draf</strong>.</p>
                        </div>
                    </div>
                    <p class="mt-4 text-[11px] font-semibold tracking-wider text-teks-sekunder">CARA MEMPERBAIKI — PILIH SALAH SATU</p>
                    <ol class="mt-2 space-y-2">
                        @if ($this->bolehAturKategori())
                            <li class="rounded-lg bg-permukaan p-3">
                                <div class="flex flex-wrap items-end gap-3">
                                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-aksi-lembut text-xs font-bold text-aksi">1</span>
                                    <div class="w-full sm:min-w-56 sm:flex-1">
                                        <label for="akun-beban" class="text-sm font-semibold">Pakai akun beban pemeliharaan untuk kategori ini</label>
                                        <select id="akun-beban" wire:model="akunBebanDipilih" class="isian mt-1" aria-invalid="{{ $errors->has('akunBebanDipilih') ? 'true' : 'false' }}">
                                            <option value="">— Pilih akun beban —</option>
                                            @foreach ($this->pilihanAkunBeban as $a)
                                                <option value="{{ $a->id }}">{{ $a->label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <button type="button" wire:click="aturAkunBeban" class="tombol-utama"><x-ikon nama="check" class="h-4 w-4" /> Pakai akun ini</button>
                                </div>
                                <x-isian.galat kunci="akunBebanDipilih" id="akun-beban" />
                                <p class="ml-9 mt-1 text-xs text-teks-redup">Akun dipasang di Master data → Kategori aset dan berlaku untuk perbaikan berikutnya.</p>
                            </li>
                        @endif
                        <li class="flex items-center gap-3 rounded-lg bg-permukaan p-3">
                            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-aksi-lembut text-xs font-bold text-aksi">{{ $this->bolehAturKategori() ? 2 : 1 }}</span>
                            <span class="flex-1 text-sm"><strong>Simpan dulu, lengkapi akun nanti</strong><br><span class="text-xs text-teks-redup">Jurnal tersimpan sebagai Draf dan otomatis diposting setelah akun diatur.</span></span>
                        </li>
                    </ol>
                </div>
            @endif

            <div class="mt-6 flex flex-wrap gap-2">
                <button type="submit" class="tombol-utama"><x-ikon nama="bolt" class="h-4 w-4" /> Simpan dan catat jurnal</button>
                <a href="{{ route('transaksi.perbaikan.index') }}" class="tombol-teks text-teks-sekunder">Batal</a>
            </div>
        </form>
    </div>

    {{-- ================= Kanan: jurnal otomatis ================= --}}
    <section class="kartu overflow-hidden xl:col-span-2 xl:sticky xl:top-20 xl:self-start" aria-labelledby="judul-jurnal-otomatis">
        <div class="flex items-start justify-between gap-3 bg-sorot px-5 py-4">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-aksi text-white"><x-ikon nama="bolt" class="h-5 w-5" /></span>
                <div>
                    <h2 id="judul-jurnal-otomatis" class="text-base font-bold">Jurnal otomatis</h2>
                    <p class="text-xs text-teks-sekunder">Tercatat sendiri saat Anda menekan Simpan.</p>
                </div>
            </div>
            @if ($this->pratinjau)
                @if ($this->pratinjau['draf'])
                    <x-status :tampilan="['label' => 'Belum lengkap', 'ikon' => 'exclamation-triangle', 'nada' => 'bahaya']" />
                @else
                    <x-status :tampilan="['label' => 'Seimbang', 'ikon' => 'check-circle', 'nada' => 'berhasil']" />
                @endif
            @endif
        </div>
        <div class="p-5" aria-live="polite">
            <dl class="mb-4 space-y-1.5 text-sm">
                <div class="flex justify-between"><dt class="text-teks-sekunder">No. jurnal</dt><dd class="kode">Dibuat otomatis</dd></div>
                <div class="flex justify-between"><dt class="text-teks-sekunder">Tanggal</dt><dd class="font-semibold">{{ $tanggal_selesai ? \Illuminate\Support\Carbon::parse($tanggal_selesai)->translatedFormat('d M Y') : '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-teks-sekunder">Sumber</dt><dd class="kode">{{ $p->nomor }}</dd></div>
            </dl>
            @if ($this->pratinjau === null)
                <p class="rounded-lg bg-latar-tabel p-3 text-sm text-teks-sekunder">Biaya 0: tidak ada jurnal yang dibentuk.</p>
            @else
                <x-jurnal-tabel :baris="$this->pratinjau['baris']" keterangan="Pratinjau jurnal biaya perbaikan" ringkas />
                @if (! $this->pratinjau['draf'])
                    <div class="mt-4 rounded-lg bg-sorot p-3 text-sm">
                        <p class="font-semibold">Artinya, dalam bahasa sehari-hari:</p>
                        <p class="mt-1"><strong class="text-aksi">Debit</strong> — beban perawatan sekolah bertambah <strong><x-uang :nilai="(float) $biaya" :sen="false" /></strong>.</p>
                        <p><strong class="text-aksi">Kredit</strong> — saldo {{ $dana?->nama ?? 'sumber dana' }} berkurang <strong><x-uang :nilai="(float) $biaya" :sen="false" /></strong>.</p>
                    </div>
                @else
                    <p class="mt-3 text-xs text-teks-sekunder">Jurnal akan disimpan sebagai <strong>Draf</strong> karena {{ implode('; ', $this->pratinjau['kurang']) }} belum diatur.</p>
                @endif
            @endif
        </div>
    </section>
</div>
