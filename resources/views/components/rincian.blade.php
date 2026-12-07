@props(['data' => []])

{{-- Daftar label–nilai. $data: [label => nilai teks]; nilai HTML lewat slot. --}}
<dl {{ $attributes->merge(['class' => 'grid grid-cols-1 gap-x-8 gap-y-4 md:grid-cols-2 xl:grid-cols-3']) }}>
    @foreach ($data as $label => $nilai)
        <div>
            <dt class="text-sm text-teks-sekunder">{{ $label }}</dt>
            <dd class="mt-0.5 font-semibold">{{ filled($nilai) ? $nilai : '—' }}</dd>
        </div>
    @endforeach
    {{ $slot }}
</dl>
