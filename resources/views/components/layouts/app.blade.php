@props([
    'judul',
    'deskripsi' => null,     {{-- kalimat penjelas di bawah judul --}}
    'remah' => [],           {{-- [['label' => 'Master data'], ['label' => 'Aset', 'url' => ...]] --}}
    'judulTersembunyi' => false, {{-- judul hanya untuk pembaca layar (mis. dasbor dengan banner) --}}
])

@php
    $pengguna = auth()->user();
    $menu = \App\Support\MenuSamping::untuk($pengguna);
    $tugasMenu = \App\Support\AntreanTugas::untuk($pengguna);
    $jumlahTugas = array_sum(array_column($tugasMenu, 'jumlah'));
    $peran = $pengguna->getRoleNames()->map(fn ($r) => match ($r) { 'sarpras' => 'Sarpras', 'kepala_sekolah' => 'Kepala Sekolah', default => $r })->implode(', ');
    $inisial = collect(preg_split('/\s+/', trim($pengguna->name)))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');
    $aktif = fn ($pola) => request()->routeIs(...(array) $pola);
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if ($ikonTab = \App\Support\LogoPassetra::url())
        <link rel="icon" href="{{ $ikonTab }}">
    @endif
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $judul }} · PASSETRA</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen overflow-x-clip bg-latar font-sans text-teks antialiased">
    <a href="#konten-utama"
       class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-permukaan focus:px-4 focus:py-3 focus:font-semibold">
        Lewati ke konten utama
    </a>

    <div class="flex min-h-screen" x-data="{ menuBuka: false }"
         @keydown.escape.window="menuBuka = false"
         @resize.window="if (window.innerWidth >= 1024) menuBuka = false">
        {{-- Latar gelap di belakang menu samping saat dibuka di layar kecil --}}
        <div x-show="menuBuka" x-cloak x-transition.opacity
             class="fixed inset-0 z-30 bg-black/40 lg:hidden"
             @click="menuBuka = false" aria-hidden="true"></div>

        {{-- ================= Menu samping (merah) ================= --}}
        <aside id="menu-samping"
               class="fixed inset-y-0 left-0 z-40 flex h-dvh w-72 max-w-[85vw] shrink-0 -translate-x-full flex-col bg-gradient-to-b from-aksi to-aksi-tekan text-white transition-transform duration-200 ease-out lg:sticky lg:top-0 lg:z-auto lg:h-screen lg:w-64 lg:max-w-none lg:translate-x-0"
               :class="menuBuka ? 'translate-x-0 shadow-2xl' : '-translate-x-full'">
            <div class="flex items-center justify-between gap-2 px-5 pb-4 pt-5">
                <a href="{{ route('dasbor') }}" @click="menuBuka = false" class="flex min-w-0 items-center gap-3">
                    @if ($logoPassetra = \App\Support\LogoPassetra::url())
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white p-0.5 shadow-md" aria-hidden="true">
                            <img src="{{ $logoPassetra }}" alt="" class="h-full w-full object-contain">
                        </span>
                    @else
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-xl font-black text-aksi shadow-sm" aria-hidden="true">P</span>
                    @endif
                    <span class="min-w-0">
                        <span class="block text-lg font-extrabold tracking-[0.15em]">PASSETRA</span>
                        <span class="block text-[11px] leading-tight text-white/85">Sistem Manajemen Aset Sekolah</span>
                    </span>
                </a>
                <button type="button" @click="menuBuka = false"
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg hover:bg-white/15 lg:hidden"
                        aria-label="Tutup menu">
                    <x-ikon nama="x-mark" class="h-6 w-6" />
                </button>
            </div>

            <div class="px-5 pb-2 md:hidden">
                <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/15 px-2.5 py-1 text-xs font-semibold text-white">
                    <x-ikon nama="calendar" class="h-3.5 w-3.5" /> TA {{ \App\Support\TahunAjaran::label() }}
                </span>
            </div>

            <p class="px-5 pb-2 pt-3 text-[11px] font-semibold tracking-widest text-white/80 lg:pt-4">MENU</p>

            <nav aria-label="Menu utama" class="flex-1 overflow-y-auto px-3 pb-4">
                <ul class="space-y-1">
                    @foreach ($menu as $grup)
                        @if (isset($grup['anak']))
                            @php
                                $grupAktif = collect($grup['anak'])->contains(fn ($a) => $aktif($a['aktif']));
                                $idGrup = 'menu-'.\Illuminate\Support\Str::slug($grup['label']);
                                $lencanaGrup = collect($grup['anak'])->sum(fn ($a) => $a['lencana'] ?? 0);
                            @endphp
                            <li x-data="{ buka: true }">
                                <button type="button"
                                        class="flex min-h-11 w-full items-center gap-3 rounded-xl px-2 text-left text-sm font-semibold hover:bg-white/10"
                                        :aria-expanded="buka.toString()" aria-controls="{{ $idGrup }}" @click="buka = !buka">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/15"><x-ikon :nama="$grup['ikon']" class="h-[18px] w-[18px]" /></span>
                                    <span class="flex-1">{{ $grup['label'] }}</span>
                                    <span class="text-xs font-semibold text-white/85">{{ $lencanaGrup ?: count($grup['anak']) }}<span class="sr-only">{{ $lencanaGrup ? ' tugas' : ' menu' }}</span></span>
                                    <x-ikon nama="chevron-up" class="h-4 w-4 transition-transform" ::class="! buka && 'rotate-180'" />
                                </button>
                                <ul id="{{ $idGrup }}" x-show="buka" x-cloak class="ml-6 mt-1 space-y-0.5 border-l border-white/25 pl-3">
                                    @foreach ($grup['anak'] as $item)
                                        @php $sedang = $aktif($item['aktif']); @endphp
                                        <li>
                                            <a href="{{ route($item['route']) }}" @click="menuBuka = false" @if ($sedang) aria-current="page" @endif
                                               class="flex min-h-11 items-center gap-2 rounded-lg px-3 text-sm {{ $sedang ? 'bg-white font-semibold text-aksi shadow-sm' : 'text-white/90 hover:bg-white/10 hover:text-white' }}">
                                                <span class="flex-1 leading-tight">{{ $item['label'] }}</span>
                                                @if (! empty($item['ai']))
                                                    <span class="inline-flex items-center gap-0.5 rounded-full bg-peringatan-latar px-1.5 py-0.5 text-[10px] font-bold text-peringatan">
                                                        <x-ikon nama="sparkles" class="h-3 w-3" />AI
                                                    </span>
                                                @endif
                                                @if (($item['lencana'] ?? 0) > 0)
                                                    <span class="angka min-w-5 rounded-full px-1.5 text-center text-[11px] font-bold {{ $sedang ? 'bg-aksi text-white' : 'bg-white/20 text-white' }}">
                                                        {{ $item['lencana'] }}<span class="sr-only"> menunggu tindakan</span>
                                                    </span>
                                                @endif
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </li>
                        @else
                            @php $sedang = $aktif($grup['aktif']); @endphp
                            <li>
                                <a href="{{ route($grup['route']) }}" @click="menuBuka = false" @if ($sedang) aria-current="page" @endif
                                   class="flex min-h-11 items-center gap-3 rounded-xl px-2 text-sm font-semibold {{ $sedang ? 'bg-white text-aksi shadow-sm' : 'hover:bg-white/10' }}">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $sedang ? 'bg-aksi text-white' : 'bg-white/15' }}"><x-ikon :nama="$grup['ikon']" class="h-[18px] w-[18px]" /></span>
                                    {{ $grup['label'] }}
                                </a>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </nav>

            <div class="p-3">
                <div class="flex items-center gap-3 rounded-xl bg-white/10 p-2.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white text-xs font-bold text-aksi" aria-hidden="true">{{ $inisial }}</span>
                    <a href="{{ route('password.ganti') }}" class="min-w-0 flex-1 rounded-md hover:underline" title="Ganti kata sandi">
                        <span class="block truncate text-sm font-semibold">{{ $pengguna->name }}</span>
                        <span class="block truncate text-xs text-white/85">{{ $peran }}</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex h-11 w-11 items-center justify-center rounded-lg hover:bg-white/15" aria-label="Keluar" title="Keluar">
                            <x-ikon nama="arrow-right-start-on-rectangle" class="h-5 w-5" />
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- ================= Konten ================= --}}
        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Bilah atas --}}
            <div class="sticky top-0 z-20 flex items-center gap-2 border-b border-garis bg-permukaan/95 px-4 py-3 backdrop-blur sm:gap-4 sm:px-6 lg:px-8">
                <button type="button" @click="menuBuka = !menuBuka" :aria-expanded="menuBuka.toString()" aria-controls="menu-samping"
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-garis-tegas text-teks hover:bg-latar lg:hidden"
                        aria-label="Buka menu navigasi">
                    <x-ikon nama="bars-3" class="h-6 w-6" />
                </button>

                <form method="GET" action="{{ route('cari') }}" role="search" class="relative min-w-0 flex-1 max-w-md"
                      x-data @keydown.window.slash="if (! ['INPUT','TEXTAREA','SELECT'].includes(document.activeElement.tagName)) { $event.preventDefault(); $refs.cari.focus() }">
                    <label for="cari-global" class="sr-only">Cari aset, nomor transaksi, atau ruangan</label>
                    <x-ikon nama="magnifying-glass" class="pointer-events-none absolute left-3 top-3 h-5 w-5 text-teks-redup" />
                    <input id="cari-global" x-ref="cari" type="search" name="q" value="{{ request()->routeIs('cari') ? request('q') : '' }}"
                           placeholder="Cari aset, transaksi, ruangan…" class="isian border-garis-tegas pl-10 pr-3 sm:pr-10">
                    <kbd class="pointer-events-none absolute right-3 top-2.5 hidden rounded border border-garis-tegas bg-latar-tabel px-1.5 text-xs text-teks-redup sm:inline-block" aria-hidden="true">/</kbd>
                </form>

                <div class="ml-auto flex shrink-0 items-center gap-2">
                    <span class="hidden min-h-9 items-center gap-1.5 rounded-lg border border-garis-tegas px-3 text-xs font-semibold text-teks-sekunder md:inline-flex">
                        <x-ikon nama="calendar" class="h-4 w-4" /> TA {{ \App\Support\TahunAjaran::label() }}
                    </span>

                    <div x-data="{ buka: false }" class="relative" @keydown.escape.window="buka = false" @click.outside="buka = false">
                        <button type="button" @click="buka = !buka" :aria-expanded="buka.toString()" aria-controls="panel-notifikasi"
                                class="relative flex h-11 w-11 items-center justify-center rounded-lg hover:bg-latar"
                                aria-label="Notifikasi: {{ $jumlahTugas }} pekerjaan menunggu">
                            <x-ikon nama="bell" class="h-5 w-5" />
                            @if ($jumlahTugas > 0)
                                <span class="angka absolute right-1 top-1 min-w-4 rounded-full bg-aksi px-1 text-center text-[10px] font-bold leading-4 text-white" aria-hidden="true">{{ $jumlahTugas > 99 ? '99+' : $jumlahTugas }}</span>
                            @endif
                        </button>
                        <div id="panel-notifikasi" x-show="buka" x-cloak class="absolute right-0 z-30 mt-2 w-[min(24rem,calc(100vw-2rem))] rounded-2xl border border-garis bg-permukaan p-2 shadow-xl">
                            <p class="px-3 pb-2 pt-1 text-sm font-bold">Perlu tindakan</p>
                            @forelse ($tugasMenu as $t)
                                <a href="{{ $t['url'] }}" class="flex min-h-11 items-start gap-3 rounded-xl px-3 py-2 hover:bg-latar">
                                    <x-ikon :nama="$t['ikon']" class="mt-0.5 h-5 w-5 shrink-0 {{ $t['nada'] === 'bahaya' ? 'text-bahaya' : 'text-teks-sekunder' }}" />
                                    <span class="text-sm"><strong class="angka">{{ $t['jumlah'] }}</strong> {{ $t['label'] }}</span>
                                </a>
                            @empty
                                <p class="flex items-center gap-2 px-3 py-3 text-sm text-berhasil"><x-ikon nama="check-circle" class="h-5 w-5" /> Tidak ada pekerjaan yang menunggu.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kepala halaman --}}
            <header class="px-4 pb-2 pt-5 sm:px-6 lg:px-8 lg:pt-6">
                @if ($remah !== [])
                    <nav aria-label="Remah roti" class="mb-1.5">
                        <ol class="flex flex-wrap items-center gap-1.5 text-xs text-teks-redup">
                            <li><a href="{{ route('dasbor') }}" class="hover:underline">Dashboard</a></li>
                            @foreach ($remah as $r)
                                <li class="flex items-center gap-1.5">
                                    <span aria-hidden="true">/</span>
                                    @if (! empty($r['url']) && ! $loop->last)
                                        <a href="{{ $r['url'] }}" class="hover:underline">{{ $r['label'] }}</a>
                                    @else
                                        <span @if ($loop->last) class="font-semibold text-teks" aria-current="page" @endif>{{ $r['label'] }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </nav>
                @endif
                <div class="flex flex-wrap items-end justify-between gap-3 sm:gap-4">
                    <div class="min-w-0">
                        <h1 class="{{ $judulTersembunyi ? 'sr-only' : 'text-2xl font-bold leading-tight tracking-tight sm:text-[28px]' }}">{{ $judul }}</h1>
                        @if ($deskripsi)<p class="mt-1 text-sm text-teks-sekunder">{{ $deskripsi }}</p>@endif
                    </div>
                    @isset($aksi)
                        <div class="flex flex-wrap items-center gap-2">{{ $aksi }}</div>
                    @endisset
                </div>
            </header>

            <main id="konten-utama" tabindex="-1" class="flex-1 space-y-5 px-4 pb-10 pt-4 sm:space-y-6 sm:px-6 lg:px-8">
                <x-notifikasi />
                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- Jendela konfirmasi di dalam halaman (pengganti confirm() bawaan browser yang bisa diblokir).
         Dipicu dari formulir: @submit.prevent="$dispatch('konfirmasi', { pesan: '...', form: $el })". --}}
    <div x-data="{ buka: false, pesan: '', form: null, mengirim: false }"
         @konfirmasi.window="pesan = $event.detail.pesan; form = $event.detail.form; mengirim = false; buka = true; $nextTick(() => $refs.ya.focus())"
         @keydown.escape.window="if (! mengirim) buka = false"
         x-show="buka" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         role="dialog" aria-modal="true" aria-labelledby="judul-konfirmasi">
        <div class="absolute inset-0 bg-black/40" x-show="buka" x-transition.opacity @click="if (! mengirim) buka = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-permukaan p-6 shadow-2xl" x-show="buka" x-transition>
            <div class="flex items-start gap-4">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-aksi-lembut text-aksi"><x-ikon nama="question-mark-circle" class="h-6 w-6" /></span>
                <div>
                    <h2 id="judul-konfirmasi" class="text-lg font-bold">Konfirmasi</h2>
                    <p class="mt-1 text-sm text-teks-sekunder" x-text="pesan"></p>
                </div>
            </div>
            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <button type="button" class="tombol-sekunder" @click="buka = false" :disabled="mengirim">Batal</button>
                <button type="button" class="tombol-utama" x-ref="ya" :disabled="mengirim"
                        @click="mengirim = true; HTMLFormElement.prototype.submit.call(form)">
                    <span x-text="mengirim ? 'Memproses…' : 'Ya, lanjutkan'"></span>
                </button>
            </div>
        </div>
    </div>

    @livewireScripts
</body>
</html>
