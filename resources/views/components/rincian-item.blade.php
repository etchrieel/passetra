@props(['label'])

<div {{ $attributes }}>
    <dt class="text-sm text-teks-sekunder">{{ $label }}</dt>
    <dd class="mt-0.5 font-semibold">{{ $slot }}</dd>
</div>
