@props(['nama'])

{{-- Ikon Heroicons (outline). Selalu dekoratif: makna wajib tersedia sebagai teks di sebelahnya. --}}
<x-dynamic-component :component="'heroicon-o-'.$nama" {{ $attributes->merge(['aria-hidden' => 'true', 'focusable' => 'false']) }} />
