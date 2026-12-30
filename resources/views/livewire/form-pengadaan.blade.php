<form method="POST" action="{{ $aksi }}" novalidate class="space-y-6">
    @csrf
    @if ($pengadaanId) @method('PUT') @endif

    <x-alur judul="Status pengajuan" keterangan="Status berubah otomatis. Anda cukup mengikuti langkah yang aktif." :posisi="0" :langkah="[
        ['judul' => 'Draf', 'keterangan' => 'Sedang diisi'],
        ['judul' => 'Diajukan', 'keterangan' => 'Diperiksa Sarpras'],
        ['judul' => 'Disetujui', 'keterangan' => 'Oleh Kepala Sekolah'],
        ['judul' => 'Barang diterima', 'keterangan' => 'Dicatat jadi aset'],
        ['judul' => 'Sudah dibayar', 'keterangan' => 'Jurnal dibuat otomatis'],
    ]" />

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- ================= Kolom kiri ================= --}}
        <div class="space-y-6 xl:col-span-2">
            <x-kartu judul="Informasi pengajuan" keterangan="Data dasar yang akan diperiksa Sarpras dan Kepala Sekolah.">
                <x-slot:aksi><x-status :tampilan="['label' => 'Draf', 'ikon' => 'pencil-square', 'nada' => 'netral']" /></x-slot:aksi>
                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div x-data="{
                            buka: false,
                            bulan: 0,
                            tahun: 2026,
                            terpilih: @js($tanggal),
                            namaBulan: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
                            init() { this.sinkronDariInput(this.terpilih); },
                            sinkronDariInput(val) {
                                const teks = (val || '').trim();
                                let d = null;
                                let m = teks.match(/^(\d{2})[\/\-](\d{2})[\/\-](\d{4})$/);
                                if (m) {
                                    this.terpilih = `${m[1]}-${m[2]}-${m[3]}`;
                                    d = new Date(+m[3], +m[2] - 1, +m[1]);
                                } else {
                                    m = teks.match(/^(\d{4})-(\d{2})-(\d{2})$/);
                                    if (m) {
                                        this.terpilih = `${m[3]}-${m[2]}-${m[1]}`;
                                        d = new Date(+m[1], +m[2] - 1, +m[3]);
                                    } else {
                                        this.terpilih = teks;
                                        d = new Date();
                                    }
                                }
                                if (d && ! isNaN(d.getTime())) {
                                    this.tahun = d.getFullYear();
                                    this.bulan = d.getMonth();
                                }
                            },
                            formatOtomatis(el) {
                                const mentah = (el.value || '').trim();
                                let hasil = '';
                                let m = mentah.match(/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})$/);
                                if (m) {
                                    hasil = `${m[3].padStart(2, '0')}-${m[2].padStart(2, '0')}-${m[1]}`;
                                } else if (/^(\d)[\/\-]$/.test(mentah)) {
                                    hasil = `0${mentah[0]}-`;
                                } else if (/^(\d{2})[\/\-](\d)[\/\-]$/.test(mentah)) {
                                    const p = mentah.match(/^(\d{2})[\/\-](\d)[\/\-]$/);
                                    hasil = `${p[1]}-0${p[2]}-`;
                                } else if (/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/.test(mentah)) {
                                    const p = mentah.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/);
                                    hasil = `${p[1].padStart(2, '0')}-${p[2].padStart(2, '0')}-${p[3]}`;
                                } else {
                                    const angka = mentah.replace(/\D/g, '').slice(0, 8);
                                    if (angka.length <= 2) {
                                        hasil = angka;
                                    } else if (angka.length <= 4) {
                                        hasil = `${angka.slice(0, 2)}-${angka.slice(2)}`;
                                    } else {
                                        hasil = `${angka.slice(0, 2)}-${angka.slice(2, 4)}-${angka.slice(4)}`;
                                    }
                                }
                                if (el.value !== hasil) {
                                    el.value = hasil;
                                }
                                this.sinkronDariInput(hasil);
                                this.$wire.set('tanggal', hasil, false);
                            },
                            selKalender() {
                                const awal = new Date(this.tahun, this.bulan, 1).getDay();
                                const jumlah = new Date(this.tahun, this.bulan + 1, 0).getDate();
                                const sel = [];
                                for (let i = 0; i < awal; i++) sel.push(null);
                                for (let h = 1; h <= jumlah; h++) {
                                    const mm = String(this.bulan + 1).padStart(2, '0');
                                    const dd = String(h).padStart(2, '0');
                                    sel.push({ hari: h, dmy: `${dd}-${mm}-${this.tahun}` });
                                }
                                return sel;
                            },
                            geserBulan(delta) {
                                const d = new Date(this.tahun, this.bulan + delta, 1);
                                this.tahun = d.getFullYear();
                                this.bulan = d.getMonth();
                            },
                            pilih(dmy) {
                                this.terpilih = dmy;
                                this.sinkronDariInput(dmy);
                                this.$refs.inputTanggal.value = dmy;
                                this.$refs.inputTanggal.dispatchEvent(new Event('input', { bubbles: true }));
                                this.$refs.inputTanggal.dispatchEvent(new Event('change', { bubbles: true }));
                                this.$wire.set('tanggal', dmy, false);
                                this.buka = false;
                            },
                            hariIni() {
                                const d = new Date();
                                const dmy = `${String(d.getDate()).padStart(2, '0')}-${String(d.getMonth() + 1).padStart(2, '0')}-${d.getFullYear()}`;
                                this.pilih(dmy);
                            }
                         }"
                         @click.outside="buka = false"
                         @keydown.escape.window="buka = false"
                         class="relative">
                        <label for="isian-tanggal" class="label">Tanggal pengajuan <span class="text-bahaya" aria-hidden="true">*</span></label>
                        <div class="relative">
                            <input id="isian-tanggal" x-ref="inputTanggal" type="text" inputmode="numeric" maxlength="10" name="tanggal"
                                   value="{{ $tanggal }}" wire:model="tanggal"
                                   @input="formatOtomatis($event.target)"
                                   @change="formatOtomatis($event.target)"
                                   placeholder="DD-MM-YYYY (mis. {{ now()->format('d-m-Y') }})" autocomplete="off"
                                   class="isian pr-11" required data-testid="input-tanggal-pengadaan"
                                   aria-invalid="{{ $errors->has('tanggal') ? 'true' : 'false' }}"
                                   aria-describedby="isian-tanggal-petunjuk @error('tanggal') isian-tanggal-galat @enderror">
                            <button id="tombol-kalender-tanggal" type="button" data-testid="tombol-kalender-tanggal"
                                    @click="buka = !buka" :aria-expanded="buka.toString()" aria-controls="kalender-tanggal-pengadaan"
                                    aria-label="Buka kalender tanggal pengajuan"
                                    class="absolute right-1 top-1 flex h-9 w-9 items-center justify-center rounded-md text-teks-sekunder hover:bg-latar hover:text-aksi">
                                <x-ikon nama="calendar" class="h-5 w-5" />
                            </button>
                        </div>
                        <div id="kalender-tanggal-pengadaan" x-show="buka" x-cloak
                             class="absolute left-0 z-30 mt-2 w-72 max-w-[calc(100vw-2rem)] rounded-xl border border-garis-tegas bg-permukaan p-3 shadow-xl">
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <button id="kalender-bulan-sebelumnya" type="button" @click="geserBulan(-1)"
                                        class="flex h-8 w-8 items-center justify-center rounded-lg hover:bg-latar" aria-label="Bulan sebelumnya">
                                    <x-ikon nama="chevron-left" class="h-4 w-4" />
                                </button>
                                <span class="text-sm font-semibold" x-text="namaBulan[bulan] + ' ' + tahun"></span>
                                <button id="kalender-bulan-berikutnya" type="button" @click="geserBulan(1)"
                                        class="flex h-8 w-8 items-center justify-center rounded-lg hover:bg-latar" aria-label="Bulan berikutnya">
                                    <x-ikon nama="chevron-right" class="h-4 w-4" />
                                </button>
                            </div>
                            <div class="mb-1 grid grid-cols-7 text-center text-[11px] font-semibold text-teks-redup">
                                <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
                            </div>
                            <div class="grid grid-cols-7 gap-1 text-center text-xs">
                                <template x-for="(item, idx) in selKalender()" :key="idx">
                                    <div>
                                        <template x-if="item">
                                            <button type="button"
                                                    :id="'kalender-hari-' + item.dmy"
                                                    :data-tanggal="item.dmy"
                                                    @click="pilih(item.dmy)"
                                                    class="flex h-8 w-full items-center justify-center rounded-lg font-medium transition-colors"
                                                    :class="terpilih === item.dmy ? 'bg-aksi font-bold text-white' : 'text-teks hover:bg-sorot hover:text-aksi'"
                                                    x-text="item.hari"></button>
                                        </template>
                                    </div>
                                </template>
                            </div>
                            <div class="mt-2 flex justify-between border-t border-garis pt-2">
                                <button id="kalender-hari-ini" type="button" @click="hariIni()" class="text-xs font-semibold text-aksi hover:underline">Hari ini</button>
                                <button id="kalender-tutup" type="button" @click="buka = false" class="text-xs text-teks-sekunder hover:text-teks">Tutup</button>
                            </div>
                        </div>
                        <p id="isian-tanggal-petunjuk" class="mt-1 text-xs text-teks-redup">Format DD-MM-YYYY (tanggal-bulan-tahun) atau pilih dari ikon kalender.</p>
                        <x-isian.galat kunci="tanggal" id="isian-tanggal" />
                    </div>
                    <div>
                        <label for="isian-unit_pemohon" class="label">Pemohon (unit kerja) <span class="text-bahaya" aria-hidden="true">*</span></label>
                        <input id="isian-unit_pemohon" name="unit_pemohon" value="{{ $unit_pemohon }}" wire:model="unit_pemohon" class="isian" required placeholder="Mis. Unit Kerja — Lab Komputer"
                               aria-invalid="{{ $errors->has('unit_pemohon') ? 'true' : 'false' }}" aria-describedby="isian-unit_pemohon-petunjuk @error('unit_pemohon') isian-unit_pemohon-galat @enderror">
                        <p id="isian-unit_pemohon-petunjuk" class="mt-1 text-xs text-teks-redup">Unit atau guru yang mengajukan</p>
                        <x-isian.galat kunci="unit_pemohon" id="isian-unit_pemohon" />
                    </div>
                    <div>
                        <label for="isian-sumber_dana_id" class="label {{ $this->saldoKurang() || $errors->has('sumber_dana_id') ? 'text-bahaya' : '' }}">
                            @if ($this->saldoKurang())<x-ikon nama="exclamation-triangle" class="mr-0.5 inline h-3.5 w-3.5" />@endif
                            Sumber dana <span class="text-bahaya" aria-hidden="true">*</span>
                        </label>
                        <div class="relative">
                            <select id="isian-sumber_dana_id" name="sumber_dana_id" wire:model.live="sumber_dana_id"
                                    class="isian sm:pr-40 {{ $this->saldoKurang() ? 'border-2 border-bahaya bg-sorot' : '' }}" required
                                    aria-invalid="{{ $this->saldoKurang() || $errors->has('sumber_dana_id') ? 'true' : 'false' }}"
                                    aria-describedby="isian-sumber_dana_id-saldo @error('sumber_dana_id') isian-sumber_dana_id-galat @enderror">
                                <option value="">— Pilih —</option>
                                @foreach ($this->pilihanSumberDana as $sd)
                                    <option value="{{ $sd->id }}" @selected((string) $sumber_dana_id === (string) $sd->id)>{{ $sd->nama }}</option>
                                @endforeach
                            </select>
                            @if ($this->sumberDana)
                                <span class="mt-1.5 inline-block rounded-full px-2 py-0.5 text-[11px] font-semibold sm:pointer-events-none sm:absolute sm:right-9 sm:top-2.5 sm:mt-0 {{ $this->saldoKurang() ? 'bg-bahaya-latar text-bahaya' : 'bg-berhasil-latar text-berhasil' }}">
                                    Saldo <x-uang :nilai="$this->sumberDana->saldo" :sen="false" />
                                </span>
                            @endif
                        </div>
                        <p id="isian-sumber_dana_id-saldo" class="mt-1 text-xs text-teks-redup">Saldo diperbarui manual oleh Sarpras di Master data → Sumber dana.</p>
                        <x-isian.galat kunci="sumber_dana_id" id="isian-sumber_dana_id" />
                    </div>
                    <div>
                        <label for="isian-nama_penyedia" class="label">Nama penyedia</label>
                        <input id="isian-nama_penyedia" name="nama_penyedia" value="{{ $nama_penyedia }}" wire:model="nama_penyedia" class="isian" placeholder="Mis. Toko Sinar Jaya">
                        <p class="mt-1 text-xs text-teks-redup">Opsional</p>
                    </div>

                    @if ($this->saldoKurang())
                        {{-- Prototipe S5: kesalahan + cara memperbaiki --}}
                        <div role="alert" class="rounded-xl border border-bahaya bg-sorot p-4 md:col-span-2">
                            <div class="flex flex-wrap items-start gap-3">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-aksi text-white"><x-ikon nama="exclamation-triangle" class="h-4 w-4" /></span>
                                <div class="min-w-0 flex-1">
                                    <p class="font-semibold text-bahaya">Saldo {{ $this->sumberDana->nama }} tidak cukup</p>
                                    <p class="text-sm text-teks">Total pengajuan <strong><x-uang :nilai="$this->total" :sen="false" /></strong>, sedangkan saldo hanya <strong><x-uang :nilai="$this->sumberDana->saldo" :sen="false" /></strong>.</p>
                                </div>
                                <x-status :tampilan="['label' => 'Kurang '.\App\Support\Uang::format($this->total - (float) $this->sumberDana->saldo, false), 'ikon' => 'minus-circle', 'nada' => 'bahaya']" />
                            </div>
                            <p class="mt-4 text-[11px] font-semibold tracking-wider text-teks-sekunder">CARA MEMPERBAIKI — PILIH SALAH SATU</p>
                            <ol class="mt-2 space-y-2">
                                @if ($this->alternatifDana->isNotEmpty())
                                    @php $alt = $this->alternatifDana->first(); @endphp
                                    <li class="flex flex-wrap items-center gap-3 rounded-lg bg-permukaan p-3 sm:flex-nowrap">
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-aksi-lembut text-xs font-bold text-aksi">1</span>
                                        <span class="min-w-0 flex-1 text-sm"><strong>Ganti sumber dana ke {{ $alt->nama }}</strong><br><span class="text-xs text-teks-redup">Saldo <x-uang :nilai="$alt->saldo" :sen="false" /> — cukup untuk pengajuan ini</span></span>
                                        <button type="button" wire:click="pakaiSumberDana({{ $alt->id }})" class="tombol-utama shrink-0">Pakai {{ $alt->nama }}</button>
                                    </li>
                                @endif
                                <li class="flex flex-wrap items-center gap-3 rounded-lg bg-permukaan p-3 sm:flex-nowrap">
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-aksi-lembut text-xs font-bold text-aksi">{{ $this->alternatifDana->isNotEmpty() ? 2 : 1 }}</span>
                                    <span class="min-w-0 flex-1 text-sm"><strong>Kurangi jumlah barang</strong><br><span class="text-xs text-teks-redup">Turunkan total minimal <x-uang :nilai="$this->total - (float) $this->sumberDana->saldo" :sen="false" /> di tabel Daftar barang</span></span>
                                    <a href="#daftar-barang" class="tombol-bahaya shrink-0">Ubah barang</a>
                                </li>
                            </ol>
                        </div>
                    @endif

                    <div class="md:col-span-2">
                        <label for="isian-keperluan" class="label">Keperluan <span class="text-bahaya" aria-hidden="true">*</span></label>
                        <textarea id="isian-keperluan" name="keperluan" wire:model="keperluan" rows="2" class="isian py-2" required
                                  aria-invalid="{{ $errors->has('keperluan') ? 'true' : 'false' }}" aria-describedby="isian-keperluan-petunjuk @error('keperluan') isian-keperluan-galat @enderror">{{ $keperluan }}</textarea>
                        <p id="isian-keperluan-petunjuk" class="mt-1 text-xs text-teks-redup">Jelaskan kebutuhan singkat, maks. 300 karakter</p>
                        <x-isian.galat kunci="keperluan" id="isian-keperluan" />
                    </div>
                </div>
            </x-kartu>

            {{-- ================= Daftar barang ================= --}}
            <section id="daftar-barang" class="kartu overflow-hidden" aria-labelledby="judul-barang">
                <div class="flex flex-wrap items-start justify-between gap-3 px-4 pb-3 pt-4 sm:px-5 sm:pt-5">
                    <div>
                        <h2 id="judul-barang" class="text-base font-bold">Daftar barang</h2>
                        <p class="text-xs text-teks-redup">{{ count($baris) }} baris · subtotal dihitung otomatis. Barang sama cukup satu baris dengan jumlah.</p>
                    </div>
                    <button id="tombol-tambah-baris" type="button" wire:click="tambahBaris" data-testid="tombol-tambah-baris" class="tombol-bahaya">
                        <x-ikon nama="plus" class="h-4 w-4" /> Tambah baris
                    </button>
                </div>
                @error('baris')
                    <p role="alert" class="mx-4 mb-3 flex items-center gap-2 rounded-lg bg-bahaya-latar px-4 py-3 text-sm text-bahaya sm:mx-5"><x-ikon nama="exclamation-circle" class="h-5 w-5" /> {{ $message }}</p>
                @enderror
                <div id="daftar-baris-barang" class="divide-y divide-garis border-y border-garis">
                    @foreach ($baris as $i => $b)
                        @php
                            $n = $i + 1;
                            $katDipilih = $this->kategori->firstWhere('id', (int) ($b['kategori_aset_id'] ?? 0));
                        @endphp
                        <div id="baris-{{ $i }}" wire:key="baris-{{ $i }}" data-baris="{{ $i }}" data-testid="baris-barang-{{ $i }}" class="space-y-4 p-4 sm:p-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-teks-sekunder">
                                    <span class="angka flex h-6 w-6 items-center justify-center rounded-full bg-aksi-lembut text-aksi">{{ $n }}</span>
                                    Baris {{ $n }}
                                </span>
                                <div class="flex items-center gap-3">
                                    <span class="text-xs text-teks-sekunder">
                                        Subtotal: <strong id="baris-{{ $i }}-subtotal" class="angka text-sm text-teks">Rp {{ number_format($this->subtotal($i), 0, ',', '.') }}</strong>
                                    </span>
                                    <button id="baris-{{ $i }}-hapus" type="button" wire:click="hapusBaris({{ $i }})" data-testid="baris-{{ $i }}-hapus"
                                            class="flex h-10 w-10 items-center justify-center rounded-lg text-teks-redup hover:bg-sorot hover:text-aksi"
                                            aria-label="Hapus baris {{ $n }}">
                                        <x-ikon nama="trash" class="h-5 w-5" />
                                    </button>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1.1fr)_7.5rem_minmax(0,1.1fr)]">
                                <div>
                                    <label for="baris-{{ $i }}-nama" class="label">Nama aset <span class="text-bahaya" aria-hidden="true">*</span></label>
                                    <input id="baris-{{ $i }}-nama" name="baris[{{ $i }}][nama_barang]" value="{{ $b['nama_barang'] ?? '' }}"
                                           wire:model="baris.{{ $i }}.nama_barang" class="isian" required placeholder="Nama barang" data-testid="baris-{{ $i }}-nama"
                                           aria-invalid="{{ $errors->has("baris.$i.nama_barang") ? 'true' : 'false' }}">
                                    <x-isian.galat :kunci="'baris.'.$i.'.nama_barang'" :id="'baris-'.$i.'-nama'" />
                                </div>

                                <div>
                                    <label for="baris-{{ $i }}-kategori" class="label">Kategori <span class="text-bahaya" aria-hidden="true">*</span></label>
                                    <select id="baris-{{ $i }}-kategori" name="baris[{{ $i }}][kategori_aset_id]"
                                            wire:model.live="baris.{{ $i }}.kategori_aset_id" class="isian" required data-testid="baris-{{ $i }}-kategori"
                                            aria-invalid="{{ $errors->has("baris.$i.kategori_aset_id") ? 'true' : 'false' }}">
                                        <option value="">— Pilih —</option>
                                        @foreach ($this->kategori as $k)
                                            <option value="{{ $k->id }}" @selected((string) ($b['kategori_aset_id'] ?? '') === (string) $k->id)>{{ $k->nama }}</option>
                                        @endforeach
                                    </select>
                                    <x-isian.galat :kunci="'baris.'.$i.'.kategori_aset_id'" :id="'baris-'.$i.'-kategori'" />
                                </div>

                                <div>
                                    <label for="baris-{{ $i }}-jumlah" class="label">Jumlah <span class="text-bahaya" aria-hidden="true">*</span></label>
                                    <div class="flex items-center rounded-lg border border-garis-isian bg-permukaan {{ $errors->has("baris.$i.jumlah") ? 'border-2 border-bahaya' : '' }}">
                                        <button id="baris-{{ $i }}-kurang" type="button" wire:click="ubahJumlah({{ $i }}, -1)"
                                                class="flex h-11 w-8 shrink-0 items-center justify-center text-teks-sekunder hover:text-aksi"
                                                aria-label="Kurangi jumlah baris {{ $n }}">
                                            <x-ikon nama="minus" class="h-4 w-4" />
                                        </button>
                                        <input id="baris-{{ $i }}-jumlah" type="number" min="1" name="baris[{{ $i }}][jumlah]"
                                               value="{{ $b['jumlah'] ?? '1' }}" wire:model.live.blur="baris.{{ $i }}.jumlah" required data-testid="baris-{{ $i }}-jumlah"
                                               class="angka h-11 w-full min-w-10 border-0 bg-transparent px-1 text-center text-sm font-semibold text-teks [appearance:textfield] focus:outline-none focus:ring-0 [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                                               aria-invalid="{{ $errors->has("baris.$i.jumlah") ? 'true' : 'false' }}">
                                        <button id="baris-{{ $i }}-tambah" type="button" wire:click="ubahJumlah({{ $i }}, 1)"
                                                class="flex h-11 w-8 shrink-0 items-center justify-center text-teks-sekunder hover:text-aksi"
                                                aria-label="Tambah jumlah baris {{ $n }}">
                                            <x-ikon nama="plus" class="h-4 w-4" />
                                        </button>
                                    </div>
                                    <x-isian.galat :kunci="'baris.'.$i.'.jumlah'" :id="'baris-'.$i.'-jumlah'" />
                                </div>

                                <div>
                                    <label for="baris-{{ $i }}-harga" class="label">Harga satuan <span class="text-bahaya" aria-hidden="true">*</span></label>
                                    <div class="flex">
                                        <span class="inline-flex min-h-11 items-center rounded-l-lg border border-r-0 border-garis-isian bg-latar-tabel px-2.5 text-xs text-teks-sekunder">Rp</span>
                                        <input id="baris-{{ $i }}-harga" type="number" min="0" step="0.01" name="baris[{{ $i }}][harga_satuan]"
                                               value="{{ $b['harga_satuan'] ?? '' }}" wire:model.live.blur="baris.{{ $i }}.harga_satuan" required data-testid="baris-{{ $i }}-harga"
                                               class="isian angka rounded-l-none" aria-invalid="{{ $errors->has("baris.$i.harga_satuan") ? 'true' : 'false' }}">
                                    </div>
                                    <x-isian.galat :kunci="'baris.'.$i.'.harga_satuan'" :id="'baris-'.$i.'-harga'" />
                                </div>
                            </div>

                            <div class="rounded-xl bg-latar-tabel p-3">
                                <p class="mb-2 text-xs font-semibold text-teks-sekunder">Rincian tambahan baris {{ $n }}</p>
                                <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 lg:grid-cols-5">
                                    <div>
                                        <label for="baris-{{ $i }}-ruangan" class="label">Ruangan tujuan <span class="text-bahaya" aria-hidden="true">*</span></label>
                                        <select id="baris-{{ $i }}-ruangan" name="baris[{{ $i }}][ruangan_id]"
                                                wire:model="baris.{{ $i }}.ruangan_id" class="isian" required data-testid="baris-{{ $i }}-ruangan"
                                                aria-invalid="{{ $errors->has("baris.$i.ruangan_id") ? 'true' : 'false' }}">
                                            <option value="">— Belum —</option>
                                            @foreach ($this->ruangan as $r)
                                                <option value="{{ $r->id }}" @selected((string) ($b['ruangan_id'] ?? '') === (string) $r->id)>{{ $r->nama }}</option>
                                            @endforeach
                                        </select>
                                        <x-isian.galat :kunci="'baris.'.$i.'.ruangan_id'" :id="'baris-'.$i.'-ruangan'" />
                                    </div>
                                    <div>
                                        <label for="baris-{{ $i }}-merek" class="label">Merek</label>
                                        <input id="baris-{{ $i }}-merek" name="baris[{{ $i }}][merek]" value="{{ $b['merek'] ?? '' }}"
                                               wire:model="baris.{{ $i }}.merek" class="isian" data-testid="baris-{{ $i }}-merek">
                                    </div>
                                    <div>
                                        <label for="baris-{{ $i }}-spesifikasi" class="label">Spesifikasi</label>
                                        <input id="baris-{{ $i }}-spesifikasi" name="baris[{{ $i }}][spesifikasi]" value="{{ $b['spesifikasi'] ?? '' }}"
                                               wire:model="baris.{{ $i }}.spesifikasi" class="isian" data-testid="baris-{{ $i }}-spesifikasi">
                                    </div>
                                    <div>
                                        <label for="baris-{{ $i }}-umur" class="label">Umur ekonomis (tahun) @if ($katDipilih?->disusutkan)<span class="text-bahaya" aria-hidden="true">*</span>@endif</label>
                                        <input id="baris-{{ $i }}-umur" type="number" min="1" max="100" step="1" name="baris[{{ $i }}][umur_ekonomis_tahun]"
                                               value="{{ $b['umur_ekonomis_tahun'] ?? '' }}" wire:model="baris.{{ $i }}.umur_ekonomis_tahun"
                                               class="isian" data-testid="baris-{{ $i }}-umur"
                                               placeholder="{{ $katDipilih?->umur_ekonomis_bulan ? 'Default '.(int) round($katDipilih->umur_ekonomis_bulan / 12).' tahun' : 'Default kategori' }}">
                                        <x-isian.galat :kunci="'baris.'.$i.'.umur_ekonomis_tahun'" :id="'baris-'.$i.'-umur'" />
                                    </div>
                                    <div>
                                        <label for="baris-{{ $i }}-residu" class="label">Residu per unit (Rp) <span class="text-bahaya" aria-hidden="true">*</span></label>
                                        <input id="baris-{{ $i }}-residu" type="number" min="0" step="0.01" name="baris[{{ $i }}][nilai_residu_satuan]"
                                               value="{{ $b['nilai_residu_satuan'] ?? '0' }}" wire:model="baris.{{ $i }}.nilai_residu_satuan"
                                               class="isian" required data-testid="baris-{{ $i }}-residu">
                                        <x-isian.galat :kunci="'baris.'.$i.'.nilai_residu_satuan'" :id="'baris-'.$i.'-residu'" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 bg-latar-tabel px-4 py-3 sm:px-5">
                    <span class="text-sm font-semibold">Total pengajuan</span>
                    <span id="total-pengajuan-baris" class="angka text-base font-bold">Rp {{ number_format($this->total, 0, ',', '.') }}</span>
                </div>

                <div class="flex items-center justify-between border-t border-garis px-4 py-3 sm:px-5">
                    <button id="tombol-tambah-baris-bawah" type="button" wire:click="tambahBaris" data-testid="tombol-tambah-baris-bawah" class="tombol-teks -ml-2">
                        <x-ikon nama="plus" class="h-4 w-4" /> Tambah baris
                    </button>
                </div>
            </section>

            <x-kartu judul="Catatan">
                <label for="isian-catatan" class="sr-only">Catatan</label>
                <textarea id="isian-catatan" name="catatan" wire:model="catatan" rows="2" class="isian py-2" placeholder="Opsional">{{ $catatan }}</textarea>
            </x-kartu>
        </div>

        {{-- ================= Kolom kanan (lengket) ================= --}}
        <div class="space-y-6 xl:sticky xl:top-20 xl:self-start">
            <section class="kartu p-5" aria-labelledby="judul-ringkasan">
                <div class="flex items-center justify-between gap-2">
                    <h2 id="judul-ringkasan" class="text-base font-bold">Ringkasan</h2>
                    @if ($this->sumberDana)
                        @if ($this->saldoKurang())
                            <x-status :tampilan="['label' => 'Saldo kurang', 'ikon' => 'exclamation-triangle', 'nada' => 'bahaya']" />
                        @else
                            <x-status :tampilan="['label' => 'Anggaran mencukupi', 'ikon' => 'check-circle', 'nada' => 'berhasil']" />
                        @endif
                    @endif
                </div>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-teks-sekunder">Jumlah barang</dt><dd class="font-semibold">{{ $this->jumlahUnit }} unit · {{ count($baris) }} jenis</dd></div>
                    <div class="flex justify-between"><dt class="text-teks-sekunder">Sumber dana</dt><dd class="font-semibold">{{ $this->sumberDana?->nama ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-teks-sekunder">Saldo tersedia</dt><dd class="font-semibold">@if ($this->sumberDana)<x-uang :nilai="$this->sumberDana->saldo" :sen="false" />@else — @endif</dd></div>
                </dl>
                <div class="mt-4 border-t border-garis pt-4">
                    <p class="text-sm text-teks-sekunder">Total pengajuan</p>
                    <p class="text-right text-2xl font-bold"><x-uang :nilai="$this->total" :sen="false" /></p>
                    @if ($this->sumberDana)
                        @php
                            $sisa = (float) $this->sumberDana->saldo - $this->total;
                            $persen = (float) $this->sumberDana->saldo > 0 ? round($this->total / (float) $this->sumberDana->saldo * 100, 1) : 100;
                        @endphp
                        <p class="mt-3 flex justify-between text-sm">
                            <span class="text-teks-sekunder">Sisa saldo</span>
                            <span class="font-bold {{ $sisa < 0 ? 'text-bahaya' : 'text-berhasil' }}"><x-uang :nilai="$sisa" :sen="false" /></span>
                        </p>
                        <div class="mt-2 h-2 rounded-full bg-netral-latar" aria-hidden="true"><div class="h-2 rounded-full bg-aksi" style="width: {{ min(100, $persen) }}%"></div></div>
                        <p class="mt-1 flex justify-between text-xs text-teks-redup">
                            <span>Terpakai {{ str_replace('.', ',', $persen) }}% dari saldo</span>
                            @if ($sisa < 0)<span class="font-semibold text-bahaya">Melebihi saldo</span>@endif
                        </p>
                    @endif
                </div>
                <div class="mt-5 space-y-2">
                    <button id="tombol-ajukan" type="submit" name="aksi" value="ajukan" data-testid="tombol-ajukan" class="tombol-utama w-full" @if ($this->saldoKurang()) disabled aria-describedby="alasan-ajukan" @endif>
                        <x-ikon nama="paper-airplane" class="h-4 w-4" /> Ajukan
                    </button>
                    @if ($this->saldoKurang())
                        <p id="alasan-ajukan" class="text-center text-xs text-teks-redup">Perbaiki sumber dana atau jumlah barang untuk mengaktifkan tombol Ajukan.</p>
                    @endif
                    <button id="tombol-simpan-draf" type="submit" name="aksi" value="draf" data-testid="tombol-simpan-draf" class="tombol-bahaya w-full"><x-ikon nama="document-check" class="h-4 w-4" /> Simpan draf</button>
                    <a href="{{ $pengadaanId ? route('transaksi.pengadaan.show', $pengadaanId) : route('transaksi.pengadaan.index') }}" class="tombol-teks w-full text-teks-sekunder">Batal</a>
                </div>
            </section>

            <section class="kartu p-5" aria-labelledby="judul-pratinjau">
                <div class="flex items-start gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-aksi-lembut text-aksi"><x-ikon nama="bolt" class="h-5 w-5" /></span>
                    <div>
                        <h2 id="judul-pratinjau" class="text-base font-bold">Pratinjau jurnal otomatis</h2>
                        <p class="text-xs text-teks-redup">Dicatat saat status Sudah dibayar</p>
                    </div>
                </div>
                <div class="mt-4" aria-live="polite">
                    @if ($this->pratinjauJurnal === [])
                        <p class="text-sm text-teks-sekunder">Isi kategori dan harga barang untuk melihat jurnal yang akan terbentuk.</p>
                    @else
                        <x-jurnal-tabel :baris="$this->pratinjauJurnal" keterangan="Pratinjau jurnal pengadaan" ringkas />
                    @endif
                </div>
            </section>
        </div>
    </div>
</form>
