@props([
    'langkah' => [],     {{-- [['judul' => 'Draf', 'keterangan' => 'Sedang diisi'], ...] --}}
    'posisi' => 0,       {{-- indeks langkah saat ini (0-based); -1 = belum mulai --}}
    'gagal' => false,    {{-- true bila alur berhenti (mis. ditolak) pada posisi --}}
    'judul' => null,
    'keterangan' => null,
])

{{-- Stepper alur status (prototipe). Setiap langkah punya angka/ikon + teks, tidak hanya warna. --}}
<section class="kartu px-4 py-4 sm:px-6 sm:py-5" aria-label="{{ $judul ?? 'Alur status' }}">
    @if ($judul || $keterangan)
        <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
            @if ($judul)<h2 class="text-base font-bold">{{ $judul }}</h2>@endif
            @if ($keterangan)<p class="text-xs text-teks-redup">{{ $keterangan }}</p>@endif
        </div>
    @endif
    <ol class="flex flex-col gap-3 sm:grid sm:gap-2" style="grid-template-columns: repeat({{ max(1, count($langkah)) }}, minmax(0, 1fr));">
        @foreach ($langkah as $i => $l)
            @php
                $selesai = $i < $posisi;
                $kini = $i === $posisi;
                $keadaan = $selesai ? 'selesai' : ($kini ? ($gagal ? 'gagal' : 'kini') : 'nanti');
            @endphp
            <li class="relative flex items-start gap-3 text-left sm:flex-col sm:items-center sm:gap-0 sm:text-center" @if ($kini) aria-current="step" @endif>
                @unless ($loop->last)
                    <span class="absolute left-4 top-8 -bottom-3 w-0.5 sm:bottom-auto sm:left-1/2 sm:top-4 sm:h-0.5 sm:w-full {{ $selesai ? 'bg-aksi' : 'bg-garis-tegas' }}" aria-hidden="true"></span>
                @endunless
                <span class="relative z-10 flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-bold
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
                <span class="flex flex-col sm:mt-2 sm:items-center">
                    <span class="text-xs font-semibold {{ $keadaan === 'nanti' ? 'text-teks-sekunder' : 'text-teks' }}">
                        {{ $l['judul'] }}
                        <span class="sr-only">({{ match ($keadaan) { 'selesai' => 'selesai', 'kini' => 'saat ini', 'gagal' => 'berhenti di sini', default => 'belum' } }})</span>
                    </span>
                    @if (! empty($l['keterangan']))
                        <span class="text-[11px] text-teks-redup">{{ $l['keterangan'] }}</span>
                    @endif
                </span>
            </li>
        @endforeach
    </ol>
</section>
