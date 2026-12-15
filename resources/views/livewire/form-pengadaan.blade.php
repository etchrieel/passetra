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
                    <div>
                        <label for="isian-tanggal" class="label">Tanggal pengajuan <span class="text-bahaya" aria-hidden="true">*</span></label>
                        <input id="isian-tanggal" type="date" name="tanggal" wire:model="tanggal" class="isian" required
                               aria-invalid="{{ $errors->has('tanggal') ? 'true' : 'false' }}" @error('tanggal') aria-describedby="isian-tanggal-galat" @enderror>
                        <x-isian.galat kunci="tanggal" id="isian-tanggal" />
                    </div>
                    <div>
                        <label for="isian-unit_pemohon" class="label">Pemohon (unit kerja) <span class="text-bahaya" aria-hidden="true">*</span></label>
                        <input id="isian-unit_pemohon" name="unit_pemohon" wire:model="unit_pemohon" class="isian" required placeholder="Mis. Unit Kerja — Lab Komputer"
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
                                    class="isian pr-40 {{ $this->saldoKurang() ? 'border-2 border-bahaya bg-sorot' : '' }}" required
                                    aria-invalid="{{ $this->saldoKurang() || $errors->has('sumber_dana_id') ? 'true' : 'false' }}"
                                    aria-describedby="isian-sumber_dana_id-saldo @error('sumber_dana_id') isian-sumber_dana_id-galat @enderror">
                                <option value="">— Pilih —</option>
                                @foreach ($this->pilihanSumberDana as $sd)
                                    <option value="{{ $sd->id }}">{{ $sd->nama }}</option>
                                @endforeach
                            </select>
                            @if ($this->sumberDana)
                                <span class="pointer-events-none absolute right-9 top-2.5 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $this->saldoKurang() ? 'bg-bahaya-latar text-bahaya' : 'bg-berhasil-latar text-berhasil' }}">
                                    Saldo <x-uang :nilai="$this->sumberDana->saldo" :sen="false" />
                                </span>
                            @endif
                        </div>
                        <p id="isian-sumber_dana_id-saldo" class="mt-1 text-xs text-teks-redup">Saldo diperbarui manual oleh Sarpras di Master data → Sumber dana.</p>
                        <x-isian.galat kunci="sumber_dana_id" id="isian-sumber_dana_id" />
                    </div>
                    <div>
                        <label for="isian-nama_penyedia" class="label">Nama penyedia</label>
                        <input id="isian-nama_penyedia" name="nama_penyedia" wire:model="nama_penyedia" class="isian" placeholder="Mis. Toko Sinar Jaya">
                        <p class="mt-1 text-xs text-teks-redup">Opsional</p>
                    </div>

                    @if ($this->saldoKurang())
                        {{-- Prototipe S5: kesalahan + cara memperbaiki --}}
                        <div role="alert" class="rounded-xl border border-bahaya bg-sorot p-4 md:col-span-2">
                            <div class="flex items-start gap-3">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-aksi text-white"><x-ikon nama="exclamation-triangle" class="h-4 w-4" /></span>
                                <div class="flex-1">
                                    <p class="font-semibold text-bahaya">Saldo {{ $this->sumberDana->nama }} tidak cukup</p>
                                    <p class="text-sm text-teks">Total pengajuan <strong><x-uang :nilai="$this->total" :sen="false" /></strong>, sedangkan saldo hanya <strong><x-uang :nilai="$this->sumberDana->saldo" :sen="false" /></strong>.</p>
                                </div>
                                <x-status :tampilan="['label' => 'Kurang '.\App\Support\Uang::format($this->total - (float) $this->sumberDana->saldo, false), 'ikon' => 'minus-circle', 'nada' => 'bahaya']" />
                            </div>
                            <p class="mt-4 text-[11px] font-semibold tracking-wider text-teks-sekunder">CARA MEMPERBAIKI — PILIH SALAH SATU</p>
                            <ol class="mt-2 space-y-2">
                                @if ($this->alternatifDana->isNotEmpty())
                                    @php $alt = $this->alternatifDana->first(); @endphp
                                    <li class="flex items-center gap-3 rounded-lg bg-permukaan p-3">
                                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-aksi-lembut text-xs font-bold text-aksi">1</span>
                                        <span class="flex-1 text-sm"><strong>Ganti sumber dana ke {{ $alt->nama }}</strong><br><span class="text-xs text-teks-redup">Saldo <x-uang :nilai="$alt->saldo" :sen="false" /> — cukup untuk pengajuan ini</span></span>
                                        <button type="button" wire:click="pakaiSumberDana({{ $alt->id }})" class="tombol-utama">Pakai {{ $alt->nama }}</button>
                                    </li>
                                @endif
                                <li class="flex items-center gap-3 rounded-lg bg-permukaan p-3">
                                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-aksi-lembut text-xs font-bold text-aksi">{{ $this->alternatifDana->isNotEmpty() ? 2 : 1 }}</span>
                                    <span class="flex-1 text-sm"><strong>Kurangi jumlah barang</strong><br><span class="text-xs text-teks-redup">Turunkan total minimal <x-uang :nilai="$this->total - (float) $this->sumberDana->saldo" :sen="false" /> di tabel Daftar barang</span></span>
                                    <a href="#daftar-barang" class="tombol-bahaya">Ubah barang</a>
                                </li>
                            </ol>
                        </div>
                    @endif

                    <div class="md:col-span-2">
                        <label for="isian-keperluan" class="label">Keperluan <span class="text-bahaya" aria-hidden="true">*</span></label>
                        <textarea id="isian-keperluan" name="keperluan" wire:model="keperluan" rows="2" class="isian py-2" required
                                  aria-invalid="{{ $errors->has('keperluan') ? 'true' : 'false' }}" aria-describedby="isian-keperluan-petunjuk @error('keperluan') isian-keperluan-galat @enderror"></textarea>
                        <p id="isian-keperluan-petunjuk" class="mt-1 text-xs text-teks-redup">Jelaskan kebutuhan singkat, maks. 300 karakter</p>
                        <x-isian.galat kunci="keperluan" id="isian-keperluan" />
                    </div>
                </div>
            </x-kartu>

            {{-- ================= Daftar barang ================= --}}
            <section id="daftar-barang" class="kartu overflow-hidden" aria-labelledby="judul-barang">
                <div class="flex flex-wrap items-start justify-between gap-3 px-5 pb-3 pt-5">
                    <div>
                        <h2 id="judul-barang" class="text-base font-bold">Daftar barang</h2>
                        <p class="text-xs text-teks-redup">{{ count($baris) }} baris · subtotal dihitung otomatis. Barang sama cukup satu baris dengan jumlah.</p>
                    </div>
                    <button type="button" wire:click="tambahBaris" class="tombol-bahaya"><x-ikon nama="plus" class="h-4 w-4" /> Tambah baris</button>
                </div>
                @error('baris')
                    <p role="alert" class="mx-5 mb-3 flex items-center gap-2 rounded-lg bg-bahaya-latar px-4 py-3 text-sm text-bahaya"><x-ikon nama="exclamation-circle" class="h-5 w-5" /> {{ $message }}</p>
                @enderror
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[700px] text-sm">
                        <caption class="sr-only">Daftar barang yang diajukan</caption>
                        <thead class="kepala-tabel border-y border-garis text-left">
                            <tr>
                                <th scope="col" class="w-8 pl-5 pr-1 py-2.5">No</th>
                                <th scope="col" class="px-2 py-2.5">Nama aset <span class="text-bahaya" aria-hidden="true">*</span></th>
                                <th scope="col" class="px-2 py-2.5">Kategori <span class="text-bahaya" aria-hidden="true">*</span></th>
                                <th scope="col" class="w-28 px-2 py-2.5">Jumlah <span class="text-bahaya" aria-hidden="true">*</span></th>
                                <th scope="col" class="w-36 px-2 py-2.5">Harga satuan <span class="text-bahaya" aria-hidden="true">*</span></th>
                                <th scope="col" class="w-28 px-2 py-2.5 text-right">Subtotal (Rp)</th>
                                <th scope="col" class="w-12 px-2 py-2.5"><span class="sr-only">Hapus</span></th>
                            </tr>
                        </thead>
                        @foreach ($baris as $i => $b)
                            @php $n = $i + 1; @endphp
                            <tbody wire:key="baris-{{ $i }}" class="border-b border-garis">
                                <tr class="align-top">
                                    <td class="pl-5 pr-1 py-3 pt-5 text-teks-sekunder angka">{{ $n }}</td>
                                    <td class="px-2 py-3">
                                        <label for="baris-{{ $i }}-nama" class="sr-only">Nama aset baris {{ $n }}</label>
                                        <input id="baris-{{ $i }}-nama" name="baris[{{ $i }}][nama_barang]" wire:model="baris.{{ $i }}.nama_barang" class="isian" required placeholder="Nama barang"
                                               aria-invalid="{{ $errors->has("baris.$i.nama_barang") ? 'true' : 'false' }}">
                                        <x-isian.galat :kunci="'baris.'.$i.'.nama_barang'" :id="'baris-'.$i.'-nama'" />
                                    </td>
                                    <td class="px-2 py-3">
                                        <label for="baris-{{ $i }}-kategori" class="sr-only">Kategori baris {{ $n }}</label>
                                        <select id="baris-{{ $i }}-kategori" name="baris[{{ $i }}][kategori_aset_id]" wire:model.live="baris.{{ $i }}.kategori_aset_id" class="isian" required
                                                aria-invalid="{{ $errors->has("baris.$i.kategori_aset_id") ? 'true' : 'false' }}">
                                            <option value="">— Pilih —</option>
                                            @foreach ($this->kategori as $k)
                                                <option value="{{ $k->id }}">{{ $k->nama }}</option>
                                            @endforeach
                                        </select>
                                        <x-isian.galat :kunci="'baris.'.$i.'.kategori_aset_id'" :id="'baris-'.$i.'-kategori'" />
                                    </td>
                                    <td class="px-2 py-3">
                                        <div class="flex items-center rounded-lg border border-garis-isian {{ $errors->has("baris.$i.jumlah") ? 'border-2 border-bahaya' : '' }}">
                                            <button type="button" wire:click="ubahJumlah({{ $i }}, -1)" class="flex h-10 w-9 items-center justify-center text-teks-sekunder hover:text-aksi" aria-label="Kurangi jumlah baris {{ $n }}"><x-ikon nama="minus" class="h-4 w-4" /></button>
                                            <label for="baris-{{ $i }}-jumlah" class="sr-only">Jumlah baris {{ $n }}</label>
                                            <input id="baris-{{ $i }}-jumlah" type="number" min="1" name="baris[{{ $i }}][jumlah]" wire:model.live.debounce.400ms="baris.{{ $i }}.jumlah" required
                                                   class="angka h-10 w-full min-w-0 border-0 bg-transparent p-0 text-center text-sm font-semibold focus:ring-0"
                                                   aria-invalid="{{ $errors->has("baris.$i.jumlah") ? 'true' : 'false' }}">
                                            <button type="button" wire:click="ubahJumlah({{ $i }}, 1)" class="flex h-10 w-9 items-center justify-center text-teks-sekunder hover:text-aksi" aria-label="Tambah jumlah baris {{ $n }}"><x-ikon nama="plus" class="h-4 w-4" /></button>
                                        </div>
                                        <x-isian.galat :kunci="'baris.'.$i.'.jumlah'" :id="'baris-'.$i.'-jumlah'" />
                                    </td>
                                    <td class="px-2 py-3">
                                        <label for="baris-{{ $i }}-harga" class="sr-only">Harga satuan baris {{ $n }}</label>
                                        <div class="flex">
                                            <span class="inline-flex min-h-11 items-center rounded-l-lg border border-r-0 border-garis-isian bg-latar-tabel px-2 text-xs text-teks-sekunder">Rp</span>
                                            <input id="baris-{{ $i }}-harga" type="number" min="0" step="0.01" name="baris[{{ $i }}][harga_satuan]" wire:model.live.debounce.400ms="baris.{{ $i }}.harga_satuan" required
                                                   class="isian angka rounded-l-none" aria-invalid="{{ $errors->has("baris.$i.harga_satuan") ? 'true' : 'false' }}">
                                        </div>
                                        <x-isian.galat :kunci="'baris.'.$i.'.harga_satuan'" :id="'baris-'.$i.'-harga'" />
                                    </td>
                                    <td class="angka px-2 py-3 pt-5 text-right font-semibold">{{ number_format($this->subtotal($i), 0, ',', '.') }}</td>
                                    <td class="px-2 py-3">
                                        <button type="button" wire:click="hapusBaris({{ $i }})" class="flex h-11 w-11 items-center justify-center rounded-lg text-teks-redup hover:bg-sorot hover:text-aksi" aria-label="Hapus baris {{ $n }}">
                                            <x-ikon nama="trash" class="h-5 w-5" />
                                        </button>
                                    </td>
                                </tr>
                                <tr>
                                    <td></td>
                                    <td colspan="5" class="px-2 pb-3">
                                        <details class="text-sm" @if ($errors->has("baris.$i.ruangan_id") || $errors->has("baris.$i.nilai_residu_satuan") || $errors->has("baris.$i.umur_ekonomis_tahun")) open @endif>
                                            <summary class="inline-flex min-h-9 cursor-pointer items-center text-xs font-semibold text-teks-sekunder hover:text-aksi">Rincian baris {{ $n }}: ruangan tujuan (wajib), merek, spesifikasi, umur, residu</summary>
                                            <div class="mt-2 grid grid-cols-1 gap-3 md:grid-cols-5">
                                                <div>
                                                    <label for="baris-{{ $i }}-ruangan" class="label">Ruangan tujuan <span class="text-bahaya" aria-hidden="true">*</span></label>
                                                    <select id="baris-{{ $i }}-ruangan" name="baris[{{ $i }}][ruangan_id]" wire:model="baris.{{ $i }}.ruangan_id" class="isian" required>
                                                        <option value="">— Belum —</option>
                                                        @foreach ($this->ruangan as $r)
                                                            <option value="{{ $r->id }}">{{ $r->nama }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div>
                                                    <label for="baris-{{ $i }}-merek" class="label">Merek</label>
                                                    <input id="baris-{{ $i }}-merek" name="baris[{{ $i }}][merek]" wire:model="baris.{{ $i }}.merek" class="isian">
                                                </div>
                                                <div>
                                                    <label for="baris-{{ $i }}-spesifikasi" class="label">Spesifikasi</label>
                                                    <input id="baris-{{ $i }}-spesifikasi" name="baris[{{ $i }}][spesifikasi]" wire:model="baris.{{ $i }}.spesifikasi" class="isian">
                                                </div>
                                                <div>
                                                    @php $katDipilih = $this->kategori->firstWhere('id', (int) ($b['kategori_aset_id'] ?? 0)); @endphp
                                                    <label for="baris-{{ $i }}-umur" class="label">Umur ekonomis (tahun) @if ($katDipilih?->disusutkan)<span class="text-bahaya" aria-hidden="true">*</span>@endif</label>
                                                    <input id="baris-{{ $i }}-umur" type="number" min="1" max="100" step="1" name="baris[{{ $i }}][umur_ekonomis_tahun]" wire:model="baris.{{ $i }}.umur_ekonomis_tahun" class="isian"
                                                           placeholder="{{ $katDipilih?->umur_ekonomis_bulan ? 'Default '.(int) round($katDipilih->umur_ekonomis_bulan / 12).' tahun' : 'Default kategori' }}">
                                                    <x-isian.galat :kunci="'baris.'.$i.'.umur_ekonomis_tahun'" :id="'baris-'.$i.'-umur'" />
                                                </div>
                                                <div>
                                                    <label for="baris-{{ $i }}-residu" class="label">Residu per unit (Rp) <span class="text-bahaya" aria-hidden="true">*</span></label>
                                                    <input id="baris-{{ $i }}-residu" type="number" min="0" step="0.01" name="baris[{{ $i }}][nilai_residu_satuan]" wire:model="baris.{{ $i }}.nilai_residu_satuan" class="isian" required>
                                                    <x-isian.galat :kunci="'baris.'.$i.'.nilai_residu_satuan'" :id="'baris-'.$i.'-residu'" />
                                                </div>
                                            </div>
                                        </details>
                                    </td>
                                    <td></td>
                                </tr>
                            </tbody>
                        @endforeach
                        <tfoot>
                            <tr class="bg-latar-tabel">
                                <td></td>
                                <th scope="row" colspan="4" class="px-2 py-3 text-left text-sm">Total pengajuan</th>
                                <td class="angka px-2 py-3 text-right text-base font-bold">{{ number_format($this->total, 0, ',', '.') }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="flex items-center justify-between px-5 py-3">
                    <button type="button" wire:click="tambahBaris" class="tombol-teks -ml-2"><x-ikon nama="plus" class="h-4 w-4" /> Tambah baris</button>
                </div>
            </section>

            <x-kartu judul="Catatan">
                <label for="isian-catatan" class="sr-only">Catatan</label>
                <textarea id="isian-catatan" name="catatan" wire:model="catatan" rows="2" class="isian py-2" placeholder="Opsional"></textarea>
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
                    <button type="submit" name="aksi" value="ajukan" class="tombol-utama w-full" @if ($this->saldoKurang()) disabled aria-describedby="alasan-ajukan" @endif>
                        <x-ikon nama="paper-airplane" class="h-4 w-4" /> Ajukan
                    </button>
                    @if ($this->saldoKurang())
                        <p id="alasan-ajukan" class="text-center text-xs text-teks-redup">Perbaiki sumber dana atau jumlah barang untuk mengaktifkan tombol Ajukan.</p>
                    @endif
                    <button type="submit" name="aksi" value="draf" class="tombol-bahaya w-full"><x-ikon nama="document-check" class="h-4 w-4" /> Simpan draf</button>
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
