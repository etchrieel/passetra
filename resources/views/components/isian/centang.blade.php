@props([
    'nama',
    'label',
    'nilai' => false,
    'petunjuk' => null,
    'id' => null,
])

@php
    $id = $id ?? 'isian-'.$nama;
    $tercentang = (bool) old($nama, $nilai);
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'md:col-span-2']) }}>
    {{-- Nilai 0 dikirim bila tidak dicentang. --}}
    <input type="hidden" name="{{ $nama }}" value="0">
    <label for="{{ $id }}" class="flex min-h-11 cursor-pointer items-center gap-3">
        <input id="{{ $id }}" name="{{ $nama }}" type="checkbox" value="1" @checked($tercentang)
               class="h-5 w-5 rounded border-garis-isian accent-aksi"
               @if ($petunjuk) aria-describedby="{{ $id }}-petunjuk" @endif>
        <span class="text-sm font-semibold">{{ $label }}</span>
    </label>
    @if ($petunjuk)
        <p id="{{ $id }}-petunjuk" class="ml-8 text-xs text-teks-redup">{{ $petunjuk }}</p>
    @endif
    <x-isian.galat :kunci="$nama" :id="$id" />
</div>
