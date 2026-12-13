@props([
    'nama',
    'label',
    'tipe' => 'text',
    'nilai' => null,
    'wajib' => false,
    'petunjuk' => null,
    'awalan' => null,     {{-- mis. "Rp" --}}
    'id' => null,
])

@php
    $kunci = trim(str_replace(['[', ']'], ['.', ''], $nama), '.');
    $id = $id ?? 'isian-'.str_replace('.', '-', $kunci);
    $sandi = $tipe === 'password';   // isian kata sandi: ada tombol mata, nilai tidak pernah ditulis ulang ke halaman
    $salah = $errors->has($kunci);
    $nilaiAkhir = $sandi ? null : old($kunci, $nilai instanceof \DateTimeInterface ? $nilai->format($tipe === 'month' ? 'Y-m' : 'Y-m-d') : $nilai);
    $deskripsi = collect([$petunjuk ? "{$id}-petunjuk" : null, $salah ? "{$id}-galat" : null])->filter()->implode(' ');
@endphp

<div {{ $attributes->only('class')->merge(['class' => '']) }}>
    <label for="{{ $id }}" class="label">
        {{ $label }}
        @if ($wajib)<span class="text-bahaya" aria-hidden="true">*</span><span class="sr-only">(wajib)</span>@endif
    </label>
    <div class="{{ $sandi ? 'relative' : 'flex' }}" @if ($sandi) x-data="{ terlihat: false }" @endif>
        @if ($awalan)
            <span class="inline-flex min-h-11 items-center rounded-l-md border border-r-0 border-garis-isian bg-latar px-3 text-sm text-teks-sekunder">{{ $awalan }}</span>
        @endif
        <input id="{{ $id }}"
               name="{{ $nama }}"
               type="{{ $tipe }}"
               @if ($sandi) x-bind:type="terlihat ? 'text' : 'password'" @endif
               value="{{ $nilaiAkhir }}"
               @if ($wajib) required aria-required="true" @endif
               aria-invalid="{{ $salah ? 'true' : 'false' }}"
               @if ($deskripsi) aria-describedby="{{ $deskripsi }}" @endif
               {{ $attributes->except('class')->merge(['class' => 'isian'.($awalan ? ' rounded-l-none' : '').($sandi ? ' pr-12' : '')]) }}>
        @if ($sandi)
            <button type="button" x-cloak @click="terlihat = ! terlihat"
                    class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-md text-teks-redup hover:text-aksi"
                    aria-controls="{{ $id }}" aria-label="Tampilkan {{ strtolower($label) }}"
                    :aria-label="(terlihat ? 'Sembunyikan ' : 'Tampilkan ') + @js(strtolower($label))">
                <span x-show="! terlihat"><x-ikon nama="eye" class="h-5 w-5" /></span>
                <span x-show="terlihat" x-cloak><x-ikon nama="eye-slash" class="h-5 w-5" /></span>
            </button>
        @endif
    </div>
    @if ($petunjuk)
        <p id="{{ $id }}-petunjuk" class="mt-1 text-xs text-teks-redup">{{ $petunjuk }}</p>
    @endif
    <x-isian.galat :kunci="$kunci" :id="$id" />
</div>
