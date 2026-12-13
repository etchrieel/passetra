@php
    $baru = ! $aset->exists;
    // Data awal pratinjau penyusutan (Alpine). Nilai akhir tetap dihitung ulang di server.
    $kelompokAwal = old('kelompok_penyusutan', $aset->kelompok_penyusutan?->value
        ?? ($aset->exists ? \App\Enums\KelompokPenyusutan::dariUmur($aset->umur_ekonomis_bulan)?->value : null));
    $pratinjau = [
        'kelompok' => (string) $kelompokAwal,
        'kategori' => (string) old('kategori_aset_id', $aset->kategori_aset_id),
        'tanggal' => (string) old('tanggal_perolehan', $aset->tanggal_perolehan?->format('Y-m-d')),
        'nilai' => (string) old('nilai_perolehan', $aset->nilai_perolehan),
        'residu' => (string) old('nilai_residu', $aset->nilai_residu),
        'saldoAwalTetap' => $aset->tanggal_saldo_awal?->format('Y-m-d'),
        'mulaiBerikutnya' => config('passetra.penyusutan.mulai') === 'bulan_berikutnya',
        'presisi' => (int) config('passetra.penyusutan.presisi', 2),
        'daftar' => \App\Enums\KelompokPenyusutan::untukJs(),
        'disusutkan' => $pilihanKategori->mapWithKeys(fn ($k) => [(string) $k->id => (bool) $k->disusutkan])->all(),
    ];
@endphp

<x-layouts.app :judul="$baru ? 'Tambah aset lama' : 'Ubah aset '.$aset->kode"
               :remah="[['label' => 'Master data'], ['label' => 'Aset', 'url' => route('master.aset.index')], ['label' => $baru ? 'Tambah' : 'Ubah']]">
    <script>
        // Pratinjau penyusutan garis lurus (cermin Aset::hitungAkumulasiAwal di server).
        window.pratinjauPenyusutan = (d) => ({
            ...d,
            kategoriDisusutkan() { return this.kategori === '' || this.disusutkan[this.kategori] !== false; },
            info() {
                if (! this.kategoriDisusutkan()) return this.daftar['tidak_disusutkan'];
                return this.daftar[this.kelompok] ?? null;
            },
            tersusutkan() { return Math.max(0, (+this.nilai || 0) - (+this.residu || 0)); },
            perBulan() {
                const i = this.info();
                if (! i) return null;
                if (! i.umur) return 0;
                const p = 10 ** this.presisi;
                return Math.round(this.tersusutkan() / i.umur * p) / p;
            },
            akhirBulan(t) { return new Date(t.getFullYear(), t.getMonth() + 1, 0); },
            saldoAwal() {
                if (! this.tanggal) return null;
                const perolehan = this.akhirBulan(new Date(this.tanggal + 'T00:00:00'));
                if (this.saldoAwalTetap) {
                    const tetap = new Date(this.saldoAwalTetap + 'T00:00:00');
                    if (tetap >= perolehan) return tetap;
                }
                const kini = new Date();
                const bulanLalu = new Date(kini.getFullYear(), kini.getMonth(), 0);
                return bulanLalu > perolehan ? bulanLalu : perolehan;
            },
            labelSaldoAwal() {
                const s = this.saldoAwal();
                return s ? s.toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) : 'akhir bulan lalu';
            },
            akumulasi() {
                const i = this.info(), s = this.saldoAwal(), pb = this.perBulan();
                if (! i || ! s || ! i.umur || ! pb) return 0;
                const t = new Date(this.tanggal + 'T00:00:00');
                const mulai = t.getFullYear() * 12 + t.getMonth() + (this.mulaiBerikutnya ? 1 : 0);
                const sampai = s.getFullYear() * 12 + s.getMonth();
                const bulan = Math.min(Math.max(0, sampai - mulai + 1), i.umur);
                return Math.round(Math.min(pb * bulan, this.tersusutkan()) * 100) / 100;
            },
            angka(x, d = 0) { return Number(x).toLocaleString('id-ID', { maximumFractionDigits: d }); },
            rupiah(x) { return x === null ? '—' : 'Rp ' + Number(x).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 }); },
        });
    </script>

    <form method="POST" action="{{ $baru ? route('master.aset.store') : route('master.aset.update', $aset) }}" novalidate class="space-y-6"
          x-data="pratinjauPenyusutan(@js($pratinjau))">
        @csrf
        @unless ($baru) @method('PUT') @endunless

        @if ($baru)
            <p class="rounded-md bg-informasi-latar px-4 py-3 text-sm text-informasi">
                <x-ikon nama="information-circle" class="mr-1 inline h-5 w-5" />
                Formulir ini untuk <strong>aset lama</strong> yang sudah dimiliki sebelum sistem dipakai. Aset dari pengadaan tercatat otomatis saat barang diterima.
            </p>
        @endif

        <x-kartu judul="Identitas aset">
            <div class="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">
                {{-- Kode aset dibuat otomatis oleh sistem (KATEGORI.TAHUN.URUT), tidak diisi di formulir. --}}
                @if ($nilaiTerkunci)
                    <x-isian.teks nama="nama" label="Nama aset" :nilai="$aset->nama" wajib class="md:col-span-2" />
                    <x-rincian :data="['Kategori' => $aset->kategori->nama]" class="md:col-span-2" />
                @else
                    <x-isian.teks nama="nama" label="Nama aset" :nilai="$aset->nama" wajib />
                    <x-isian.pilihan nama="kategori_aset_id" label="Kategori aset" :pilihan="$pilihanKategori->pluck('nama', 'id')->all()"
                                     :nilai="$aset->kategori_aset_id" wajib x-model="kategori" />
                @endif
                <x-isian.pilihan nama="ruangan_id" label="Ruangan" :pilihan="$pilihanRuangan->pluck('nama', 'id')->all()"
                                 :nilai="$aset->ruangan_id" kosong="— Pilih ruangan —" wajib />
                <x-isian.pilihan nama="kondisi" label="Kondisi" :pilihan="$pilihanKondisi" :nilai="$aset->kondisi" :kosong="null" wajib />
                <x-isian.teks nama="merek" label="Merek" :nilai="$aset->merek" />
                <x-isian.teks nama="nomor_seri" label="Nomor seri" :nilai="$aset->nomor_seri" />
                <x-isian.area nama="spesifikasi" label="Spesifikasi" :nilai="$aset->spesifikasi" />
                <x-isian.area nama="keterangan" label="Keterangan" :nilai="$aset->keterangan" />
            </div>
        </x-kartu>

        <x-kartu judul="Nilai & penyusutan">
            @if ($nilaiTerkunci)
                <p class="mb-4 flex gap-2 rounded-md bg-netral-latar px-4 py-3 text-sm text-teks-sekunder">
                    <x-ikon nama="lock-closed" class="h-5 w-5 shrink-0" />
                    Nilai aset terkunci karena aset berasal dari pengadaan atau sudah memiliki transaksi/penyusutan. Perubahan nilai akan membuat jurnal tidak sesuai.
                </p>
                <x-rincian>
                    <x-rincian-item label="Tanggal perolehan">{{ $aset->tanggal_perolehan->format('d-m-Y') }}</x-rincian-item>
                    <x-rincian-item label="Nilai perolehan"><x-uang :nilai="$aset->nilai_perolehan" /></x-rincian-item>
                    <x-rincian-item label="Nilai residu"><x-uang :nilai="$aset->nilai_residu" /></x-rincian-item>
                    @php $kelompokAset = $aset->kelompok_penyusutan ?? \App\Enums\KelompokPenyusutan::dariUmur($aset->umur_ekonomis_bulan); @endphp
                    <x-rincian-item label="Kategori penyusutan">{{ $kelompokAset?->teksPilihan() ?? '—' }}</x-rincian-item>
                    <x-rincian-item label="Masa manfaat">{{ $aset->umur_ekonomis_bulan }} bulan</x-rincian-item>
                    <x-rincian-item label="Akumulasi penyusutan awal"><x-uang :nilai="$aset->akumulasi_penyusutan_awal" /></x-rincian-item>
                    <x-rincian-item label="Nilai buku saat ini"><x-uang :nilai="$aset->nilaiBuku()" /></x-rincian-item>
                </x-rincian>
            @else
                <div class="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">
                    <x-isian.teks nama="tanggal_perolehan" label="Tanggal perolehan" tipe="date" :nilai="$aset->tanggal_perolehan" wajib x-model="tanggal" />
                    <x-isian.pilihan nama="sumber_dana_id" label="Sumber dana perolehan" :pilihan="$pilihanSumberDana->pluck('nama', 'id')->all()"
                                     :nilai="$aset->sumber_dana_id" kosong="— Pilih sumber dana —" wajib />
                    <x-isian.teks nama="nilai_perolehan" label="Nilai perolehan" tipe="number" step="0.01" min="0" awalan="Rp" :nilai="$aset->nilai_perolehan" wajib x-model="nilai" />
                    <x-isian.teks nama="nilai_residu" label="Nilai residu" wajib tipe="number" step="0.01" min="0" awalan="Rp" :nilai="$aset->nilai_residu" x-model="residu"
                                  petunjuk="Perkiraan nilai sisa di akhir masa manfaat; isi 0 bila tidak ada." />
                    {{-- Kategori penyusutan: menentukan masa manfaat & tarif garis lurus. --}}
                    <div>
                        <label for="isian-kelompok_penyusutan" class="label">Kategori penyusutan <span class="text-bahaya" aria-hidden="true">*</span><span class="sr-only">(wajib)</span></label>
                        <select id="isian-kelompok_penyusutan" name="kelompok_penyusutan" class="isian" x-model="kelompok" required
                                :disabled="! kategoriDisusutkan()"
                                aria-invalid="{{ $errors->has('kelompok_penyusutan') ? 'true' : 'false' }}"
                                aria-describedby="isian-kelompok_penyusutan-petunjuk @error('kelompok_penyusutan') isian-kelompok_penyusutan-galat @enderror">
                            <option value="">— Pilih kategori penyusutan —</option>
                            @foreach (\App\Enums\KelompokPenyusutan::pilihanBergolongan() as $golongan => $opsi)
                                <optgroup label="{{ $golongan }}">
                                    @foreach ($opsi as $nilai => $teks)
                                        <option value="{{ $nilai }}" @selected((string) $kelompokAwal === $nilai)>{{ $teks }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        {{-- Saat select dinonaktifkan (kategori tidak disusutkan), nilainya tetap dikirim. --}}
                        <template x-if="! kategoriDisusutkan()"><input type="hidden" name="kelompok_penyusutan" value="tidak_disusutkan"></template>
                        <p id="isian-kelompok_penyusutan-petunjuk" class="mt-1 text-xs text-teks-redup"
                           x-text="kategoriDisusutkan() ? 'Masa manfaat & tarif mengikuti tabel kelompok harta (lihat penjelasan di bawah).' : 'Kategori aset ini tidak disusutkan.'">
                            Masa manfaat & tarif mengikuti tabel kelompok harta.
                        </p>
                        <x-isian.galat kunci="kelompok_penyusutan" id="isian-kelompok_penyusutan" />
                    </div>

                    {{-- Hasil hitung otomatis (pratinjau; nilai akhir dihitung ulang di server). --}}
                    <div>
                        <p class="label">Hasil perhitungan otomatis</p>
                        <dl class="grid grid-cols-2 gap-x-4 gap-y-1.5 rounded-lg border border-garis-tegas bg-latar-tabel px-4 py-3 text-sm">
                            <dt class="text-teks-sekunder">Masa manfaat</dt>
                            <dd class="text-right font-semibold" x-text="info() ? info().tahun + ' tahun (' + info().umur + ' bulan)' : '—'">—</dd>
                            <dt class="text-teks-sekunder">Tarif per tahun</dt>
                            <dd class="text-right font-semibold" x-text="info() && info().umur ? angka(info().tarif, 2) + '%' : '—'">—</dd>
                            <dt class="text-teks-sekunder">Penyusutan per bulan</dt>
                            <dd class="angka text-right font-semibold" x-text="rupiah(perBulan())">—</dd>
                            <dt class="text-teks-sekunder">Akumulasi s.d. <span x-text="labelSaldoAwal()"></span></dt>
                            <dd class="angka text-right font-semibold" x-text="rupiah(akumulasi())">—</dd>
                            <dt class="border-t border-garis-tegas pt-1.5 font-semibold">Nilai buku awal</dt>
                            <dd class="angka border-t border-garis-tegas pt-1.5 text-right font-bold text-aksi" x-text="rupiah(Math.max(0, (+nilai || 0) - akumulasi()))">—</dd>
                        </dl>
                        <p class="mt-1 text-xs text-teks-redup">Metode garis lurus, mulai bulan setelah perolehan. Penyusutan berikutnya dicatat otomatis tiap bulan.</p>
                    </div>

                    <details class="rounded-lg border border-garis-tegas md:col-span-2">
                        <summary class="flex min-h-11 cursor-pointer items-center gap-2 px-4 text-sm font-semibold hover:text-aksi">
                            <x-ikon nama="information-circle" class="h-5 w-5" /> Penjelasan kategori penyusutan (Kelompok 1–4 & Bangunan)
                        </summary>
                        <div class="overflow-x-auto border-t border-garis-tegas">
                            <table class="w-full text-sm">
                                <caption class="sr-only">Tabel kelompok harta berwujud dan tarif penyusutan</caption>
                                <thead class="kepala-tabel text-left">
                                    <tr>
                                        <th scope="col" class="px-4 py-2">Kelompok harta berwujud</th>
                                        <th scope="col" class="px-3 py-2 text-center">Masa manfaat</th>
                                        <th scope="col" class="px-3 py-2 text-center">Garis lurus</th>
                                        <th scope="col" class="px-3 py-2 text-center">Saldo menurun</th>
                                        <th scope="col" class="px-4 py-2">Contoh aset</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-garis">
                                    @foreach (\App\Enums\KelompokPenyusutan::cases() as $k)
                                        @continue($k === \App\Enums\KelompokPenyusutan::TidakDisusutkan)
                                        @if ($loop->first || $k === \App\Enums\KelompokPenyusutan::BangunanPermanen)
                                            <tr class="bg-sorot"><th scope="rowgroup" colspan="5" class="px-4 py-1.5 text-left text-xs font-bold">{{ $k->golongan() }}</th></tr>
                                        @endif
                                        <tr>
                                            <th scope="row" class="px-4 py-2 text-left font-semibold">{{ $k->label() }}</th>
                                            <td class="px-3 py-2 text-center">{{ $k->masaManfaatTahun() }} tahun</td>
                                            <td class="px-3 py-2 text-center">{{ str_replace('.', ',', (string) $k->tarifGarisLurus()) }}%</td>
                                            <td class="px-3 py-2 text-center">{{ $k->tarifSaldoMenurun() ? str_replace('.', ',', (string) $k->tarifSaldoMenurun()).'%' : '—' }}</td>
                                            <td class="px-4 py-2 text-teks-sekunder">{{ $k->contoh() }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <p class="border-t border-garis-tegas px-4 py-2 text-xs text-teks-redup">PASSETRA memakai metode garis lurus. Tarif saldo menurun ditampilkan sebagai informasi.</p>
                        </div>
                    </details>
                </div>
            @endif
        </x-kartu>

        <x-aksi-form label="Simpan" :batal="$baru ? route('master.aset.index') : route('master.aset.show', $aset)" />
    </form>
</x-layouts.app>
