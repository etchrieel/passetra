@props([
    'nama',
    'label',
    'pilihan' => [],        {{-- array nilai => teks --}}
    'nilai' => null,
    'kosong' => '— Pilih —', {{-- null = tanpa opsi kosong --}}
    'wajib' => false,
    'petunjuk' => null,
    'id' => null,
])

@php
    $kunci = trim(str_replace(['[', ']'], ['.', ''], $nama), '.');
    $id = $id ?? 'isian-'.str_replace('.', '-', $kunci);
    $salah = $errors->has($kunci);
    $nilaiAwal = $nilai instanceof \BackedEnum ? $nilai->value : $nilai;
    $terpilih = (string) old($kunci, $nilaiAwal);
    $deskripsi = collect([$petunjuk ? "{$id}-petunjuk" : null, $salah ? "{$id}-galat" : null])->filter()->implode(' ');
@endphp

<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="label">
        {{ $label }}
        @if ($wajib)<span class="text-bahaya" aria-hidden="true">*</span><span class="sr-only">(wajib)</span>@endif
    </label>
    <select id="{{ $id }}"
            name="{{ $nama }}"
            @if ($wajib) required aria-required="true" @endif
            aria-invalid="{{ $salah ? 'true' : 'false' }}"
            @if ($deskripsi) aria-describedby="{{ $deskripsi }}" @endif
            {{ $attributes->except('class')->merge(['class' => 'isian']) }}>
        @if ($kosong !== null)
            <option value="">{{ $kosong }}</option>
        @endif
        @foreach ($pilihan as $nilaiOpsi => $teks)
            <option value="{{ $nilaiOpsi }}" @selected($terpilih !== '' && (string) $nilaiOpsi === $terpilih)>{{ $teks }}</option>
        @endforeach
    </select>
    @if ($petunjuk)
        <p id="{{ $id }}-petunjuk" class="mt-1 text-xs text-teks-redup">{{ $petunjuk }}</p>
    @endif
    <x-isian.galat :kunci="$kunci" :id="$id" />
</div>
