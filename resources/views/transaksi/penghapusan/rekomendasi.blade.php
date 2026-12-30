@php
    $labelFaktor = ['kondisi' => 'Kondisi aset', 'umur' => 'Umur vs umur ekonomis', 'biaya_perbaikan' => 'Biaya perbaikan', 'nilai_buku' => 'Nilai buku', 'frekuensi_pemakaian' => 'Frekuensi pemakaian'];
    $warnaSkor = fn ($hasil) => match ($hasil) {
        \App\Enums\HasilRekomendasi::DisarankanDihapus => ['kotak' => 'bg-bahaya-latar text-bahaya', 'batang' => 'bg-aksi'],
        \App\Enums\HasilRekomendasi::Dipertimbangkan => ['kotak' => 'bg-peringatan-latar text-peringatan', 'batang' => 'bg-peringatan'],
        default => ['kotak' => 'bg-berhasil-latar text-berhasil', 'batang' => 'bg-berhasil'],
    };
    $saran = fn ($hasil) => match ($hasil) {
        \App\Enums\HasilRekomendasi::DisarankanDihapus => 'Ajukan penghapusan ke Kepala Sekolah; sertakan skor ini sebagai bahan pertimbangan.',
        \App\Enums\HasilRekomendasi::Dipertimbangkan => 'Periksa fisik aset; bila perbaikan lebih mahal dari manfaatnya, ajukan penghapusan.',
        default => 'Aset masih layak dipakai. Lakukan perawatan rutin dan nilai ulang tahun depan.',
    };
    $kunciTab = request('hasil', '');
    $tab = [['label' => 'Semua kandidat', 'jumlah' => $jumlahKandidat, 'url' => request()->fullUrlWithQuery(['hasil' => null, 'page' => null]), 'aktif' => $kunciTab === '']];
    foreach ($pilihanHasil as $nilai => $label) {
        $tab[] = ['label' => $label, 'jumlah' => $perHasil[$nilai] ?? 0, 'url' => request()->fullUrlWithQuery(['hasil' => $nilai, 'page' => null]), 'aktif' => $kunciTab === $nilai];
    }
@endphp

<x-layouts.app judul="Rekomendasi penghapusan aset" deskripsi="AI membantu memilih aset yang layak dihapus. Keputusan akhir tetap ditetapkan Kepala Sekolah."
               :remah="[['label' => 'Transaksi'], ['label' => 'Penghapusan', 'url' => route('transaksi.penghapusan.index')], ['label' => 'Rekomendasi']]">
    <x-slot:aksi>
        @can('hitungSkor', \App\Models\Penghapusan::class)
            <x-tombol-konfirmasi :aksi="route('transaksi.penghapusan.hitung-skor')" varian="bahaya" ikon="arrow-path" label="Analisis ulang"
                                 pesan="Hitung ulang skor untuk semua aset Tersedia dan Rusak berat?" />
        @endcan
    </x-slot:aksi>

    {{-- Ringkasan temuan --}}
    <section class="kartu flex flex-wrap items-center gap-4 p-4 sm:gap-6 sm:p-5" aria-label="Ringkasan rekomendasi">
        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-peringatan-latar text-peringatan"><x-ikon nama="sparkles" class="h-6 w-6" /></span>
        <div class="min-w-0 flex-1">
            <p class="font-bold">AI menemukan {{ ($perHasil['disarankan_dihapus'] ?? 0) + ($perHasil['dipertimbangkan'] ?? 0) }} aset yang perlu ditinjau</p>
            <p class="text-xs text-teks-redup">
                Analisis terakhir: {{ $terakhirDihitung ? \Illuminate\Support\Carbon::parse($terakhirDihitung)->translatedFormat('d M Y, H.i') : 'belum pernah' }}
                · {{ $jumlahDinilai }} dari {{ $jumlahKandidat }} aset sudah dinilai
            </p>
        </div>
        <dl class="flex w-full flex-wrap justify-between gap-4 text-center sm:w-auto sm:gap-8">
            @foreach ($pilihanHasil as $nilai => $label)
                <div>
                    <dd class="angka text-2xl font-bold {{ $nilai === 'disarankan_dihapus' ? 'text-bahaya' : ($nilai === 'dipertimbangkan' ? 'text-peringatan' : 'text-teks') }}">{{ $perHasil[$nilai] ?? 0 }}</dd>
                    <dt class="text-xs text-teks-sekunder">{{ $label }}</dt>
                </div>
            @endforeach
        </dl>
    </section>

    <x-daftar.tab :item="$tab" label="Saring menurut rekomendasi" />

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- ================= Kartu kandidat ================= --}}
        <div class="space-y-4 xl:col-span-2">
            @forelse ($aset as $a)
                @php $r = $a->rekomendasiTerakhir; @endphp
                <article class="kartu p-5" aria-labelledby="aset-{{ $a->id }}">
                    <div class="flex flex-wrap items-start gap-4">
                        @if ($r)
                            @php $w = $warnaSkor($r->hasil); @endphp
                            <div class="flex h-20 w-20 shrink-0 flex-col items-center justify-center rounded-xl {{ $w['kotak'] }}">
                                <span class="angka text-3xl font-extrabold">{{ (int) round((float) $r->skor) }}</span>
                                <span class="text-[11px]">dari 100</span>
                            </div>
                        @else
                            <div class="flex h-20 w-20 shrink-0 flex-col items-center justify-center rounded-xl bg-netral-latar text-teks-sekunder">
                                <span class="text-2xl font-bold">—</span><span class="text-[11px]">belum dinilai</span>
                            </div>
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($r)<span class="text-[11px] font-bold uppercase tracking-wider {{ $warnaSkor($r->hasil)['kotak'] }} rounded px-1.5">{{ $r->hasil->label() }}</span>@endif
                                <x-status :tampilan="$a->kondisi" />
                            </div>
                            <h2 id="aset-{{ $a->id }}" class="mt-1 text-lg font-bold">{{ $a->nama }}</h2>
                            <p class="text-xs text-teks-sekunder"><span class="kode text-[11px]">{{ $a->kode }}</span> · {{ $a->kategori->nama }}</p>
                            @if ($r)
                                <div class="mt-2 h-1.5 w-full max-w-md rounded-full bg-netral-latar" aria-hidden="true">
                                    <div class="h-1.5 rounded-full {{ $warnaSkor($r->hasil)['batang'] }}" style="width: {{ min(100, (float) $r->skor) }}%"></div>
                                </div>
                            @endif
                        </div>
                        <div class="flex w-full flex-wrap items-center justify-between gap-2 sm:w-auto sm:flex-col sm:items-end sm:gap-1">
                            @if (in_array($a->id, $diusulkan, true))
                                <x-status :tampilan="['label' => 'Sudah diusulkan', 'ikon' => 'paper-airplane', 'nada' => 'informasi']" />
                            @else
                                @can('create', \App\Models\Penghapusan::class)
                                    <a href="{{ route('transaksi.penghapusan.create', ['aset' => $a->id]) }}" class="{{ $r?->hasil === \App\Enums\HasilRekomendasi::DisarankanDihapus ? 'tombol-utama' : 'tombol-bahaya' }}">
                                        Ajukan penghapusan<span class="sr-only"> {{ $a->kode }}</span>
                                    </a>
                                @endcan
                            @endif
                            @can('hitungSkor', \App\Models\Penghapusan::class)
                                <form method="POST" action="{{ route('transaksi.penghapusan.hitung-skor') }}">
                                    @csrf
                                    <input type="hidden" name="aset_id" value="{{ $a->id }}">
                                    <button type="submit" class="tombol-teks text-xs text-teks-sekunder"><x-ikon nama="arrow-path" class="h-3.5 w-3.5" /> {{ $r ? 'Nilai ulang' : 'Hitung skor' }}<span class="sr-only"> {{ $a->kode }}</span></button>
                                </form>
                            @endcan
                        </div>
                    </div>

                    @if ($r)
                        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-5">
                            <div class="md:col-span-3">
                                <p class="text-[11px] font-semibold tracking-wider text-teks-sekunder">ALASAN AI</p>
                                <ul class="mt-2 space-y-1.5 text-sm">
                                    @foreach (collect($r->rincian)->sortByDesc('kontribusi')->take(3) as $f)
                                        <li class="flex gap-2">
                                            <x-ikon :nama="$f['kontribusi'] > 0 ? 'check' : 'minus'" class="mt-0.5 h-4 w-4 shrink-0 {{ $f['kontribusi'] > 0 ? 'text-aksi' : 'text-teks-redup' }}" />
                                            <span>{{ $f['penjelasan'] }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                            <dl class="grid grid-cols-2 gap-2 text-xs md:col-span-2">
                                <div class="rounded-lg bg-latar-tabel p-2"><dt class="text-teks-redup">Harga beli</dt><dd class="font-semibold"><x-uang :nilai="$a->nilai_perolehan" :sen="false" /></dd></div>
                                <div class="rounded-lg bg-latar-tabel p-2"><dt class="text-teks-redup">Nilai buku</dt><dd class="font-semibold">{{ $r->rincian['nilai_buku']['nilai_mentah'] ?? '—' }}</dd></div>
                                <div class="rounded-lg bg-latar-tabel p-2"><dt class="text-teks-redup">Biaya perbaikan</dt><dd class="font-semibold">{{ $r->rincian['biaya_perbaikan']['nilai_mentah'] ?? '—' }}</dd></div>
                                <div class="rounded-lg bg-latar-tabel p-2"><dt class="text-teks-redup">Dipakai (12 bln)</dt><dd class="font-semibold">{{ $r->rincian['frekuensi_pemakaian']['nilai_mentah'] ?? '—' }}</dd></div>
                            </dl>
                        </div>
                        <p class="mt-4 flex gap-2 border-t border-garis pt-3 text-sm">
                            <x-ikon nama="light-bulb" class="h-4 w-4 shrink-0 text-peringatan" />
                            <span><strong>Saran tindak lanjut.</strong> {{ $saran($r->hasil) }}</span>
                        </p>
                        <details class="mt-2">
                            <summary class="inline-flex min-h-9 cursor-pointer items-center gap-1 text-xs font-semibold text-teks-sekunder hover:text-aksi"><x-ikon nama="eye" class="h-4 w-4" /> Lihat rincian skor per faktor</summary>
                            <div class="mt-3"><x-rincian-skor :rekomendasi="$r" /></div>
                        </details>
                    @endif
                </article>
            @empty
                <section class="kartu">
                    <x-daftar.kosong judul="Belum ada aset yang dapat dinilai"
                                     pesan="Rekomendasi hanya untuk aset berstatus Tersedia atau Rusak berat. Tambahkan aset di Master data, lalu klik Analisis ulang."
                                     :difilter="request()->filled('hasil') || request()->filled('cari')" :aturUlang="route('transaksi.penghapusan.rekomendasi')" ikon="scale" />
                </section>
            @endforelse

            @if ($aset->hasPages())
                <div class="kartu flex justify-end px-5 py-3">{{ $aset->links() }}</div>
            @endif
        </div>

        {{-- ================= Kolom samping ================= --}}
        <div class="space-y-6 xl:sticky xl:top-20 xl:self-start">
            <x-kartu judul="Cara AI menilai" ikon="sparkles" keterangan="Skor 0–100 dari lima faktor. Semakin tinggi skor, semakin layak aset dihapus.">
                <ul class="space-y-3">
                    @foreach ($bobot as $faktor => $b)
                        <li>
                            <div class="flex justify-between text-sm"><span>{{ $labelFaktor[$faktor] ?? $faktor }}</span><span class="angka font-semibold">{{ $b }}%</span></div>
                            <div class="mt-1 h-1.5 rounded-full bg-netral-latar" aria-hidden="true"><div class="h-1.5 rounded-full bg-aksi" style="width: {{ $b / max($bobot) * 100 }}%"></div></div>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-4 flex flex-wrap gap-2">
                    <x-status :tampilan="['label' => $ambang['disarankan_dihapus'].'–100 Disarankan dihapus', 'ikon' => 'trash', 'nada' => 'bahaya']" />
                    <x-status :tampilan="['label' => $ambang['dipertimbangkan'].'–'.($ambang['disarankan_dihapus'] - 1).' Dipertimbangkan', 'ikon' => 'scale', 'nada' => 'peringatan']" />
                    <x-status :tampilan="['label' => '0–'.($ambang['dipertimbangkan'] - 1).' Dipertahankan', 'ikon' => 'shield-check', 'nada' => 'berhasil']" />
                </div>
                <p class="mt-3 text-xs text-teks-redup">Penilai berbobot deterministik di server sekolah (tanpa layanan AI luar): data yang sama selalu menghasilkan skor yang sama.</p>
            </x-kartu>

            <x-kartu judul="Langkah penghapusan">
                <ol class="space-y-3">
                    @foreach ([['AI memberi rekomendasi', 'Anda di sini'], ['Sarpras mengajukan', 'Pilih kandidat, isi alasan'], ['Kepala Sekolah memutuskan', 'Keputusan akhir'], ['Jurnal tercatat otomatis', 'Saat disetujui']] as $i => [$j, $k])
                        <li class="flex items-start gap-3">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $i === 0 ? 'bg-aksi text-white' : 'bg-netral-latar text-teks-sekunder' }}">{{ $i + 1 }}</span>
                            <span><span class="block text-sm font-semibold">{{ $j }}</span><span class="block text-xs text-teks-redup">{{ $k }}</span></span>
                        </li>
                    @endforeach
                </ol>
            </x-kartu>
        </div>
    </div>
</x-layouts.app>
