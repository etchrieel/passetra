@props(['kunci', 'id'])

{{-- Pesan kesalahan tepat di bawah isian: penyebab + cara memperbaiki (dari Form Request). --}}
@error($kunci)
    <p id="{{ $id }}-galat" class="mt-1 flex items-start gap-1.5 text-sm text-bahaya">
        <x-ikon nama="exclamation-circle" class="mt-0.5 h-4 w-4 shrink-0" />
        <span>{{ $message }}</span>
    </p>
@enderror
