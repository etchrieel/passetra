{{--
    Popup (toast) di kanan atas untuk hasil aksi: berhasil, perhatian, atau gagal.
    - Berhasil hilang sendiri setelah 5 detik; perhatian & gagal setelah 10 detik.
    - Arahkan kursor/fokus ke popup untuk menahannya; tombol × menutup.
    - Gagal validasi formulir: popup ringkas + pesan rinci tetap di bawah tiap isian.
    role="status"/"alert" agar terbaca pembaca layar.
--}}
@php
    $daftarPopup = [];

    if (session('berhasil')) {
        $daftarPopup[] = ['jenis' => 'berhasil', 'judul' => 'Berhasil', 'pesan' => session('berhasil')];
    }
    if (session('peringatan')) {
        $daftarPopup[] = ['jenis' => 'peringatan', 'judul' => 'Perhatian', 'pesan' => session('peringatan')];
    }

    $galatUmum = collect(['umum', 'status'])->filter(fn ($k) => $errors->has($k));
    foreach ($galatUmum as $kunci) {
        $daftarPopup[] = ['jenis' => 'gagal', 'judul' => 'Gagal diproses', 'pesan' => $errors->first($kunci)];
    }

    $isianSalah = collect($errors->keys())->reject(fn ($k) => in_array($k, ['umum', 'status'], true));
    if ($isianSalah->count() === 1 && $galatUmum->isEmpty()) {
        // Satu kesalahan (mis. login gagal): tampilkan pesannya langsung.
        $daftarPopup[] = ['jenis' => 'gagal', 'judul' => 'Gagal', 'pesan' => $errors->first($isianSalah->first())];
    } elseif ($isianSalah->count() > 1 && $galatUmum->isEmpty()) {
        $daftarPopup[] = [
            'jenis' => 'gagal',
            'judul' => 'Gagal disimpan',
            'pesan' => "Ada {$isianSalah->count()} isian yang belum benar. Periksa isian yang ditandai merah, lalu simpan ulang.",
        ];
    }

    $gaya = [
        'berhasil' => ['ikon' => 'check-circle', 'warna' => 'border-berhasil text-berhasil', 'latar' => 'bg-berhasil-latar', 'role' => 'status', 'durasi' => 5000],
        'peringatan' => ['ikon' => 'exclamation-triangle', 'warna' => 'border-peringatan text-peringatan', 'latar' => 'bg-peringatan-latar', 'role' => 'status', 'durasi' => 10000],
        'gagal' => ['ikon' => 'x-circle', 'warna' => 'border-bahaya text-bahaya', 'latar' => 'bg-bahaya-latar', 'role' => 'alert', 'durasi' => 10000],
    ];
@endphp

@if ($daftarPopup !== [])
    <div class="pointer-events-none fixed right-4 top-4 z-50 flex w-[calc(100%-2rem)] max-w-sm flex-col gap-3" aria-live="polite">
        @foreach ($daftarPopup as $popup)
            @php $g = $gaya[$popup['jenis']]; @endphp
            <div x-data="{ tampil: true, sisa: {{ $g['durasi'] }}, mulai: null, waktu: null,
                           jalan() { this.mulai = Date.now(); this.waktu = setTimeout(() => this.tampil = false, this.sisa) },
                           tahan() { clearTimeout(this.waktu); this.sisa -= Date.now() - this.mulai } }"
                 x-init="jalan()"
                 x-show="tampil"
                 x-transition:enter="transition duration-200 ease-out"
                 x-transition:enter-start="translate-x-4 opacity-0"
                 x-transition:enter-end="translate-x-0 opacity-100"
                 x-transition:leave="transition duration-150 ease-in"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @mouseenter="tahan()" @mouseleave="jalan()" @focusin="tahan()" @focusout="jalan()"
                 role="{{ $g['role'] }}"
                 data-popup="{{ $popup['jenis'] }}"
                 class="pointer-events-auto flex gap-3 rounded-lg border-l-4 {{ $g['warna'] }} {{ $g['latar'] }} px-4 py-3 text-sm shadow-lg">
                <x-ikon :nama="$g['ikon']" class="h-5 w-5 shrink-0" />
                <p class="flex-1"><span class="font-semibold">{{ $popup['judul'] }}.</span> {{ $popup['pesan'] }}</p>
                <button type="button" @click="tampil = false" class="-mr-1 -mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-md hover:bg-black/5" aria-label="Tutup pemberitahuan">
                    <x-ikon nama="x-mark" class="h-4 w-4" />
                </button>
            </div>
        @endforeach
    </div>
@endif
