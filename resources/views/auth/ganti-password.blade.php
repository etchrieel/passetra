<x-layouts.tamu judul="Ganti kata sandi">
    <form method="POST" action="{{ route('password.ganti.simpan') }}" class="space-y-4" novalidate>
        @csrf
        @method('PUT')
        <x-isian.teks nama="password_lama" label="Kata sandi saat ini" tipe="password" wajib autocomplete="current-password" />
        <x-isian.teks nama="password" label="Kata sandi baru" tipe="password" wajib autocomplete="new-password"
                      :petunjuk="'Minimal '.config('passetra.akun_awal.panjang_password_minimal').' karakter, berisi huruf dan angka.'" />
        <x-isian.teks nama="password_confirmation" label="Ulangi kata sandi baru" tipe="password" wajib autocomplete="new-password" />
        <div class="flex flex-wrap gap-2">
            <button type="submit" class="tombol-utama">Simpan kata sandi</button>
            @unless (auth()->user()->wajib_ganti_password)
                <a href="{{ route('dasbor') }}" class="tombol-sekunder">Batal</a>
            @endunless
        </div>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="mt-4">
        @csrf
        <button type="submit" class="tombol-teks -ml-2">Keluar</button>
    </form>
</x-layouts.tamu>
