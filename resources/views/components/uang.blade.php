@props(['nilai', 'sen' => true])

{{-- Nilai negatif selalu bertanda minus (mis. -Rp 1.000,00), tidak hanya diwarnai. --}}
<span {{ $attributes->merge(['class' => 'angka whitespace-nowrap']) }}>{{ \App\Support\Uang::format($nilai, $sen) }}</span>
