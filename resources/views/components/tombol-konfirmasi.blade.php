@props([
    'aksi',                 {{-- URL tujuan --}}
    'label',
    'pesan',                {{-- kalimat konfirmasi --}}
    'metode' => 'POST',     {{-- POST | DELETE --}}
    'varian' => 'utama',    {{-- utama | sekunder | bahaya --}}
    'ikon' => null,
])

<form method="POST" action="{{ $aksi }}" x-data @submit.prevent="$dispatch('konfirmasi', { pesan: @js($pesan), form: $el })" class="inline">
    @csrf
    @if (strtoupper($metode) !== 'POST')
        @method($metode)
    @endif
    {{ $slot }}
    <button type="submit" class="tombol-{{ $varian }}">
        @if ($ikon)<x-ikon :nama="$ikon" class="h-5 w-5" />@endif
        {{ $label }}
    </button>
</form>
