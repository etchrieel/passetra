@props([
    'aksi',
    'label' => 'Tolak',
    'judul' => 'Alasan penolakan',
])

{{-- Tombol tolak yang membuka isian alasan (wajib). --}}
<div x-data="{ buka: @js($errors->has('alasan')) }" class="inline-block">
    <button type="button" class="tombol-bahaya" @click="buka = true" x-show="!buka" :aria-expanded="buka.toString()">
        <x-ikon nama="x-circle" class="h-5 w-5" /> {{ $label }}
    </button>
    <form method="POST" action="{{ $aksi }}" x-show="buka" x-cloak novalidate class="mt-2 w-full max-w-lg space-y-3 rounded-md border border-bahaya bg-permukaan p-4">
        @csrf
        <x-isian.area nama="alasan" :label="$judul" wajib petunjuk="Jelaskan alasannya agar pemohon memahami." />
        <div class="flex gap-2">
            <button type="submit" class="tombol-bahaya">{{ $label }}</button>
            <button type="button" class="tombol-sekunder" @click="buka = false">Batal</button>
        </div>
    </form>
</div>
