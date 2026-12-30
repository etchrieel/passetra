<form method="POST" action="{{ $aksi }}" novalidate class="space-y-6">
    @csrf
    @if ($peminjamanId) @method('PUT') @endif

    <x-alur :posisi="0" :langkah="[
        ['judul' => 'Diajukan', 'keterangan' => 'Sedang dicatat'],
        ['judul' => 'Dipinjam', 'keterangan' => 'Aset diserahkan'],
        ['judul' => 'Sudah dikembalikan', 'keterangan' => 'Ditandai Sarpras'],
    ]" />

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-kartu judul="Informasi peminjaman" keterangan="Isi kapan dan untuk apa aset dipinjam. Peminjam bisa siswa, guru, atau tenaga kependidikan.">
                <x-slot:aksi><x-status :tampilan="['label' => 'Draf', 'ikon' => 'pencil-square', 'nada' => 'netral']" /></x-slot:aksi>

                <fieldset class="mb-5">
                    <legend class="label">Jenis peminjam</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($pilihanJenis as $nilai => $teks)
                            <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border px-4 text-sm {{ $jenis === $nilai ? 'border-2 border-aksi bg-sorot font-semibold text-aksi' : 'border-garis-isian' }}">
                                <input type="radio" value="{{ $nilai }}" wire:model.live="jenis" class="h-4 w-4 accent-aksi">
                                <x-ikon :nama="\App\Enums\JenisPeminjam::from($nilai)->ikon()" class="h-4 w-4" /> {{ $teks }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <input type="hidden" name="peminjam_id" value="{{ $peminjam_id }}">
                        @if ($this->peminjamTerpilih)
                            <p class="label">Peminjam</p>
                            <div class="flex min-h-11 items-center justify-between gap-2 rounded-lg border border-garis-isian px-3">
                                <span class="flex items-center gap-2 text-sm"><x-ikon nama="user" class="h-4 w-4 text-teks-redup" />
                                    <strong>{{ $this->peminjamTerpilih->nama }}</strong> — {{ $this->peminjamTerpilih->jenis->label() }}</span>
                                <button type="button" wire:click="gantiPeminjam" class="tombol-teks text-xs">Ganti</button>
                            </div>
                            <p class="mt-1 text-xs text-teks-redup">{{ $this->peminjamTerpilih->jenis->labelNomorInduk() }} {{ $this->peminjamTerpilih->nomor_induk }} · {{ $this->peminjamTerpilih->keterangan_singkat ?? '—' }}</p>
                        @else
                            <label for="cari-peminjam" class="label">Peminjam ({{ mb_strtolower($this->jenisEnum->label()) }}) <span class="text-bahaya" aria-hidden="true">*</span></label>
                            <div class="relative">
                                <x-ikon nama="user" class="pointer-events-none absolute left-3 top-3 h-5 w-5 text-teks-redup" />
                                <input id="cari-peminjam" type="search" wire:model.live.debounce.300ms="cariPeminjam" class="isian pl-10" autocomplete="off"
                                       placeholder="Ketik nama atau {{ $this->jenisEnum->labelNomorInduk() }}"
                                       aria-invalid="{{ $errors->has('peminjam_id') ? 'true' : 'false' }}" aria-describedby="cari-peminjam-hasil @error('peminjam_id') cari-peminjam-galat @enderror">
                            </div>
                            <div id="cari-peminjam-hasil" aria-live="polite">
                                @if ($this->hasilCariPeminjam->isNotEmpty())
                                    <ul class="mt-1 divide-y divide-garis overflow-hidden rounded-lg border border-garis-tegas bg-permukaan shadow-lg">
                                        @foreach ($this->hasilCariPeminjam as $p)
                                            <li>
                                                <button type="button" wire:click="pilihPeminjam({{ $p->id }})" class="flex min-h-11 w-full items-center justify-between gap-2 px-3 text-left text-sm hover:bg-sorot">
                                                    <span class="font-semibold">{{ $p->nama }}</span>
                                                    <span class="text-xs text-teks-sekunder">{{ $p->nomor_induk }} · {{ $p->keterangan_singkat ?? '—' }}</span>
                                                </button>
                                            </li>
                                        @endforeach
                                    </ul>
                                @elseif (mb_strlen(trim($cariPeminjam)) >= 2)
                                    <p class="mt-1 text-xs text-teks-sekunder">Tidak ditemukan. Periksa ejaan atau jenis peminjam, atau tambahkan di <a href="{{ route('master.peminjam.create') }}" class="tautan">Master data → Peminjam</a>.</p>
                                @else
                                    <p class="mt-1 text-xs text-teks-redup">Sesuai master data peminjam</p>
                                @endif
                            </div>
                        @endif
                        <x-isian.galat kunci="peminjam_id" id="cari-peminjam" />
                    </div>

                    <div>
                        <label for="isian-tanggal_pinjam" class="label">Tanggal pinjam <span class="text-bahaya" aria-hidden="true">*</span></label>
                        <input id="isian-tanggal_pinjam" type="date" name="tanggal_pinjam" wire:model.live="tanggal_pinjam" class="isian" required min="{{ now()->toDateString() }}"
                               aria-invalid="{{ $errors->has('tanggal_pinjam') ? 'true' : 'false' }}">
                        <x-isian.galat kunci="tanggal_pinjam" id="isian-tanggal_pinjam" />
                    </div>
                    <div>
                        <label for="isian-tanggal_jatuh_tempo" class="label">Jatuh tempo kembali <span class="text-bahaya" aria-hidden="true">*</span></label>
                        <input id="isian-tanggal_jatuh_tempo" type="date" name="tanggal_jatuh_tempo" wire:model.live="tanggal_jatuh_tempo" class="isian" required
                               min="{{ $tanggal_pinjam }}" @if ($this->batasJatuhTempo) max="{{ $this->batasJatuhTempo }}" @endif
                               aria-invalid="{{ $errors->has('tanggal_jatuh_tempo') ? 'true' : 'false' }}"
                               aria-describedby="isian-tanggal_jatuh_tempo-petunjuk @error('tanggal_jatuh_tempo') isian-tanggal_jatuh_tempo-galat @enderror">
                        <p id="isian-tanggal_jatuh_tempo-petunjuk" class="mt-1 text-xs text-teks-redup">
                            @if ($this->lamaMaksimal)Maksimal {{ $this->lamaMaksimal }} hari @if ($this->batasJatuhTempo)(paling lambat {{ \Illuminate\Support\Carbon::parse($this->batasJatuhTempo)->translatedFormat('d M Y') }})@endif @else Tanpa batas lama pinjam @endif
                        </p>
                        <x-isian.galat kunci="tanggal_jatuh_tempo" id="isian-tanggal_jatuh_tempo" />
                    </div>

                    @if ($this->jenisEnum === \App\Enums\JenisPeminjam::Siswa)
                        <div>
                            <label for="isian-penanggung_jawab_id" class="label">Guru penanggung jawab (opsional)</label>
                            <select id="isian-penanggung_jawab_id" name="penanggung_jawab_id" wire:model="penanggung_jawab_id" class="isian"
                                    aria-invalid="{{ $errors->has('penanggung_jawab_id') ? 'true' : 'false' }}">
                                <option value="">— Tanpa penanggung jawab —</option>
                                @foreach ($this->guru as $g)
                                    <option value="{{ $g->id }}">{{ $g->nama }}</option>
                                @endforeach
                            </select>
                            <x-isian.galat kunci="penanggung_jawab_id" id="isian-penanggung_jawab_id" />
                        </div>
                    @endif
                    <div class="{{ $this->jenisEnum === \App\Enums\JenisPeminjam::Siswa ? '' : 'md:col-span-2' }}">
                        <label for="isian-keperluan" class="label">Keperluan <span class="text-bahaya" aria-hidden="true">*</span></label>
                        <input id="isian-keperluan" name="keperluan" wire:model="keperluan" class="isian" required placeholder="Mis. Lomba presentasi antarkelas XI"
                               aria-invalid="{{ $errors->has('keperluan') ? 'true' : 'false' }}" @error('keperluan') aria-describedby="isian-keperluan-galat" @enderror>
                        <x-isian.galat kunci="keperluan" id="isian-keperluan" />
                    </div>
                    <input type="hidden" name="tanggal_pengajuan" value="{{ $tanggal_pengajuan }}">
                </div>
            </x-kartu>
        </div>

        {{-- ================= Ringkasan ================= --}}
        <section class="kartu p-5 xl:sticky xl:top-20 xl:self-start" aria-labelledby="judul-ringkasan">
            <div class="flex items-center justify-between gap-2">
                <h2 id="judul-ringkasan" class="text-base font-bold">Ringkasan</h2>
                @if (count($aset_ids) > 0)
                    <x-status :tampilan="['label' => 'Semua tersedia', 'ikon' => 'check-circle', 'nada' => 'berhasil']" />
                @endif
            </div>
            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-teks-sekunder">Jumlah aset</dt><dd class="font-semibold">{{ count($aset_ids) }} unit</dd></div>
                <div class="flex justify-between"><dt class="text-teks-sekunder">Tanggal</dt><dd class="font-semibold">
                    @if ($this->lamaHari){{ \Illuminate\Support\Carbon::parse($tanggal_pinjam)->translatedFormat('d') }}–{{ \Illuminate\Support\Carbon::parse($tanggal_jatuh_tempo)->translatedFormat('d M Y') }}@else — @endif
                </dd></div>
            </dl>
            <div class="mt-4 border-t border-garis pt-4">
                <p class="text-sm text-teks-sekunder">Lama peminjaman</p>
                <p class="text-right text-2xl font-bold {{ $this->lamaHari && $this->lamaMaksimal && $this->lamaHari > $this->lamaMaksimal ? 'text-bahaya' : '' }}">
                    {{ $this->lamaHari ? $this->lamaHari.' hari' : '—' }}
                </p>
                @if ($this->lamaHari && $this->lamaMaksimal && $this->lamaHari > $this->lamaMaksimal)
                    <p class="text-right text-xs font-semibold text-bahaya">Melebihi batas {{ $this->lamaMaksimal }} hari</p>
                @endif
            </div>
            <p class="mt-4 flex gap-2 rounded-lg bg-sorot p-3 text-xs text-teks">
                <x-ikon nama="information-circle" class="h-4 w-4 shrink-0 text-aksi" />
                Setelah disimpan, Sarpras menyerahkan aset ke peminjam (ketersediaan diperiksa ulang) dan status menjadi Dipinjam.
            </p>
            <div class="mt-5 space-y-2">
                <button type="submit" class="tombol-utama w-full"><x-ikon nama="paper-airplane" class="h-4 w-4" /> Simpan pengajuan</button>
                <a href="{{ $peminjamanId ? route('transaksi.peminjaman.show', $peminjamanId) : route('transaksi.peminjaman.index') }}" class="tombol-teks w-full text-teks-sekunder">Batal</a>
            </div>
        </section>
    </div>

    {{-- ================= Aset yang dipinjam ================= --}}
    <section class="kartu overflow-hidden" aria-labelledby="judul-aset">
        @foreach ($aset_ids as $id)
            <input type="hidden" name="aset_ids[]" value="{{ $id }}">
        @endforeach
        <div class="px-5 pb-3 pt-5">
            <h2 id="judul-aset" class="text-base font-bold">Aset yang dipinjam</h2>
            <p class="text-xs text-teks-redup">Pilih aset dari daftar di bawah. Ketersediaan dicek otomatis untuk tanggal yang dipilih.</p>
        </div>
        @error('aset_ids')
            <p role="alert" class="mx-5 mb-3 flex gap-2 rounded-lg bg-bahaya-latar px-4 py-3 text-sm text-bahaya"><x-ikon nama="exclamation-circle" class="h-5 w-5 shrink-0" /> {{ $message }}</p>
        @enderror
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <caption class="sr-only">Aset yang dipinjam</caption>
                <thead class="kepala-tabel border-y border-garis text-left">
                    <tr>
                        <th scope="col" class="w-10 px-5 py-2.5">No</th>
                        <th scope="col" class="px-2 py-2.5">Aset</th>
                        <th scope="col" class="px-2 py-2.5">Kategori</th>
                        <th scope="col" class="px-2 py-2.5">Lokasi sekarang</th>
                        <th scope="col" class="px-2 py-2.5">Ketersediaan</th>
                        <th scope="col" class="w-12 px-2 py-2.5"><span class="sr-only">Hapus</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis">
                    @forelse ($this->asetTerpilih as $i => $a)
                        <tr wire:key="dipilih-{{ $a->id }}">
                            <td class="angka px-5 py-3 text-teks-sekunder">{{ $i + 1 }}</td>
                            <td class="px-2 py-3"><p class="font-semibold">{{ $a->nama }}</p><p class="kode text-[11px] text-teks-redup">{{ $a->kode }}</p></td>
                            <td class="px-2 py-3">{{ $a->kategori->nama }}</td>
                            <td class="px-2 py-3">{{ $a->ruangan?->nama ?? '—' }}</td>
                            <td class="px-2 py-3"><x-status :tampilan="['label' => 'Tersedia', 'ikon' => 'check-circle', 'nada' => 'berhasil']" /></td>
                            <td class="px-2 py-3">
                                <button type="button" wire:click="hapusAset({{ $a->id }})" class="flex h-11 w-11 items-center justify-center rounded-lg text-teks-redup hover:bg-sorot hover:text-aksi" aria-label="Hapus {{ $a->kode }} dari daftar">
                                    <x-ikon nama="trash" class="h-5 w-5" />
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-6 text-center text-teks-sekunder">Belum ada aset. Cari dan tambahkan aset di bawah.</td></tr>
                    @endforelse
                </tbody>
                <tfoot><tr class="bg-latar-tabel"><td></td><th scope="row" colspan="3" class="px-2 py-3 text-left">Jumlah unit dipinjam</th><td class="angka px-2 py-3 font-bold" colspan="2">{{ count($aset_ids) }}</td></tr></tfoot>
            </table>
        </div>

        <div class="border-t border-garis p-5">
            <label for="cari-aset" class="label">Tambah aset — cari aset tersedia</label>
            <div class="relative md:max-w-md">
                <x-ikon nama="magnifying-glass" class="pointer-events-none absolute left-3 top-3 h-5 w-5 text-teks-redup" />
                <input id="cari-aset" type="search" wire:model.live.debounce.300ms="cariAset" class="isian pl-10 {{ $cariAset !== '' ? 'isian-aktif' : '' }}" placeholder="Kode, nama, merek, atau nomor seri" aria-describedby="cari-aset-hasil">
            </div>
            <div id="cari-aset-hasil" aria-live="polite" class="mt-3">
                @if ($this->asetTersedia->isNotEmpty())
                    <ul class="grid grid-cols-1 gap-2 md:grid-cols-2">
                        @foreach ($this->asetTersedia as $a)
                            <li wire:key="tersedia-{{ $a->id }}" class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-garis px-3 py-2 sm:flex-nowrap sm:gap-3">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold">{{ $a->nama }}</p>
                                    <p class="text-xs text-teks-redup"><span class="kode text-[11px]">{{ $a->kode }}</span> · {{ $a->kategori->nama }} · {{ $a->ruangan?->nama ?? 'Tanpa ruangan' }}</p>
                                </div>
                                <button type="button" wire:click="tambahAset({{ $a->id }})" class="tombol-bahaya shrink-0" aria-label="Tambahkan {{ $a->kode }}"><x-ikon nama="plus" class="h-4 w-4" /> Tambah</button>
                            </li>
                        @endforeach
                    </ul>
                @else
                    {{-- Prototipe S13: keadaan kosong yang menjelaskan alasannya --}}
                    <div class="flex flex-col items-center rounded-xl border border-dashed border-garis-tegas px-6 py-8 text-center">
                        <span class="mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-sorot"><x-ikon nama="calendar-days" class="h-7 w-7 text-aksi" /></span>
                        <p class="font-bold">
                            @if (trim($cariAset) !== '')Tidak ada “{{ $cariAset }}” yang tersedia @else Tidak ada aset tersedia @endif
                            @if ($this->lamaHari) untuk {{ \Illuminate\Support\Carbon::parse($tanggal_pinjam)->translatedFormat('d') }}–{{ \Illuminate\Support\Carbon::parse($tanggal_jatuh_tempo)->translatedFormat('d M Y') }}@endif
                        </p>
                        <p class="mt-1 max-w-lg text-sm text-teks-sekunder">Aset serupa sedang dipakai atau diperbaiki pada tanggal itu. Coba tanggal lain, atau hapus pencarian untuk melihat aset lain.</p>
                        <div class="mt-4 flex flex-wrap justify-center gap-2">
                            @if (trim($cariAset) !== '')
                                <button type="button" wire:click="$set('cariAset', '')" class="tombol-bahaya"><x-ikon nama="x-mark" class="h-4 w-4" /> Hapus pencarian</button>
                            @endif
                            <a href="#isian-tanggal_pinjam" class="tombol-utama"><x-ikon nama="calendar" class="h-4 w-4" /> Ubah tanggal pinjam</a>
                        </div>
                        @if ($this->asetTidakTersedia->isNotEmpty())
                            <p class="mt-6 text-[11px] font-semibold tracking-wider text-teks-sekunder">ASET DI SEKOLAH YANG SERUPA</p>
                            <ul class="mt-2 w-full max-w-xl space-y-2 text-left">
                                @foreach ($this->asetTidakTersedia as $t)
                                    <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-garis px-3 py-2 sm:flex-nowrap sm:gap-3">
                                        <span><span class="text-sm font-semibold">{{ $t['aset']->nama }}</span><br><span class="text-xs text-teks-redup"><span class="kode text-[11px]">{{ $t['aset']->kode }}</span> · {{ $t['alasan'] }}</span></span>
                                        <x-status :tampilan="['label' => $t['label'], 'ikon' => 'information-circle', 'nada' => $t['nada']]" />
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </section>
</form>
