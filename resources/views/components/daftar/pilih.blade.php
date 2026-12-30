@props(['nama', 'label', 'pilihan' => [], 'semua' => 'Semua'])

{{-- Filter berlabel (select). Filter yang sedang dipakai diberi garis merah (prototipe). --}}
@php
    $id = 'filter-'.$nama;
    $dipakai = request()->filled($nama);
@endphp
<div class="w-full sm:w-auto">
    <label for="{{ $id }}" class="label">{{ $label }}</label>
    <select id="{{ $id }}" name="{{ $nama }}" class="isian w-full sm:min-w-44 {{ $dipakai ? 'isian-aktif' : '' }}" onchange="this.form.requestSubmit()">
        <option value="">{{ $semua }}</option>
        @foreach ($pilihan as $nilai => $teks)
            <option value="{{ $nilai }}" @selected((string) request($nama) === (string) $nilai)>{{ $teks }}</option>
        @endforeach
    </select>
</div>
