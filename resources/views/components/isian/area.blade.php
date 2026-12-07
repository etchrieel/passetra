@props([
    'nama',
    'label',
    'nilai' => null,
    'wajib' => false,
    'petunjuk' => null,
    'baris' => 3,
    'id' => null,
])

@php
    $kunci = trim(str_replace(['[', ']'], ['.', ''], $nama), '.');
    $id = $id ?? 'isian-'.str_replace('.', '-', $kunci);
    $salah = $errors->has($kunci);
    $deskripsi = collect([$petunjuk ? "{$id}-petunjuk" : null, $salah ? "{$id}-galat" : null])->filter()->implode(' ');
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'md:col-span-2']) }}>
    <label for="{{ $id }}" class="label">
        {{ $label }}
        @if ($wajib)<span class="text-bahaya" aria-hidden="true">*</span><span class="sr-only">(wajib)</span>@endif
    </label>
    <textarea id="{{ $id }}"
              name="{{ $nama }}"
              rows="{{ $baris }}"
              @if ($wajib) required aria-required="true" @endif
              aria-invalid="{{ $salah ? 'true' : 'false' }}"
              @if ($deskripsi) aria-describedby="{{ $deskripsi }}" @endif
              {{ $attributes->except('class')->merge(['class' => 'isian py-2']) }}>{{ old($kunci, $nilai) }}</textarea>
    @if ($petunjuk)
        <p id="{{ $id }}-petunjuk" class="mt-1 text-xs text-teks-redup">{{ $petunjuk }}</p>
    @endif
    <x-isian.galat :kunci="$kunci" :id="$id" />
</div>
