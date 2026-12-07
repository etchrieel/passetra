{{-- Pesan sesi & kesalahan umum. role="status"/"alert" agar terbaca pembaca layar. --}}
@if (session('berhasil'))
    <div role="status" class="flex gap-3 rounded-md border border-berhasil bg-berhasil-latar px-4 py-3 text-sm text-berhasil">
        <x-ikon nama="check-circle" class="h-5 w-5 shrink-0" />
        <p><span class="font-semibold">Berhasil.</span> {{ session('berhasil') }}</p>
    </div>
@endif

@if (session('peringatan'))
    <div role="status" class="flex gap-3 rounded-md border border-peringatan bg-peringatan-latar px-4 py-3 text-sm text-peringatan">
        <x-ikon nama="exclamation-triangle" class="h-5 w-5 shrink-0" />
        <p><span class="font-semibold">Perhatian.</span> {{ session('peringatan') }}</p>
    </div>
@endif

@foreach (['umum', 'status'] as $kunci)
    @error($kunci)
        <div role="alert" class="flex gap-3 rounded-md border border-bahaya bg-bahaya-latar px-4 py-3 text-sm text-bahaya">
            <x-ikon nama="x-circle" class="h-5 w-5 shrink-0" />
            <p><span class="font-semibold">Tidak dapat diproses.</span> {{ $message }}</p>
        </div>
    @enderror
@endforeach
