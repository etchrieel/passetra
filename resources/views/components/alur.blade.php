@props([
    'langkah' => [],     {{-- [['judul' => 'Draf', 'keterangan' => 'Sedang diisi'], ...] --}}
    'posisi' => 0,       {{-- indeks langkah saat ini (0-based); -1 = belum mulai --}}
    'gagal' => false,    {{-- true bila alur berhenti (mis. ditolak) pada posisi --}}
    'judul' => null,
    'keterangan' => null,
])

{{-- Stepper alur status (prototipe). Setiap langkah punya angka/ikon + teks, tidak hanya warna. --}}
<section class="kartu px-6 py-5" aria-label="{{ $judul ?? 'Alur status' }}">
    @if ($judul || $keterangan)
        <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
            @if ($judul)<h2 class="text-base font-bold">{{ $judul }}</h2>@endif
            @if ($keterangan)<p class="text-xs text-teks-redup">{{ $keterangan }}</p>@endif
        </div>
    @endif
    <ol class="grid gap-2" style="grid-template-columns: repeat({{ max(1, count($langkah)) }}, minmax(0, 1fr));">
        @foreach ($langkah as $i => $l)
            @php
                $selesai = $i < $posisi;
                $kini = $i === $posisi;
                $keadaan = $selesai ? 'selesai' : ($kini ? ($gagal ? 'gagal' : 'kini') : 'nanti');
            @endphp
            <li class="relative flex flex-col items-center text-center" @if ($kini) aria-current="step" @endif>
                @unless ($loop->last)
                    <span class="absolute left-1/2 top-4 h-0.5 w-full {{ $selesai ? 'bg-aksi' : 'bg-garis-tegas' }}" aria-hidden="true"></span>
                @endunless
                <span class="relative z-10 flex h-8 w-8 items-center justify-center rounded-full text-sm font-bold
                    {{ match ($keadaan) {
                        'selesai' => 'bg-aksi text-white',
                        'kini' => 'border-2 border-aksi bg-permukaan text-aksi ring-4 ring-aksi-lembut',
                        'gagal' => 'bg-bahaya-latar text-bahaya ring-2 ring-bahaya',
                        default => 'border border-garis-tegas bg-permukaan text-teks-redup',
                    } }}">
                    @if ($keadaan === 'selesai')
                        <x-ikon nama="check" class="h-4 w-4" />
                    @elseif ($keadaan === 'gagal')
                        <x-ikon nama="x-mark" class="h-4 w-4" />
                    @else
                        {{ $i + 1 }}
                    @endif
                </span>
                <span class="mt-2 text-xs font-semibold {{ $keadaan === 'nanti' ? 'text-teks-sekunder' : 'text-teks' }}">
                    {{ $l['judul'] }}
                    <span class="sr-only">({{ match ($keadaan) { 'selesai' => 'selesai', 'kini' => 'saat ini', 'gagal' => 'berhenti di sini', default => 'belum' } }})</span>
                </span>
                @if (! empty($l['keterangan']))
                    <span class="text-[11px] text-teks-redup">{{ $l['keterangan'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</section>
