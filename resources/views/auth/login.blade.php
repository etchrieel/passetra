<x-layouts.tamu judul="Masuk" :tampilkanJudul="false">
    <form method="POST" action="{{ route('login.simpan') }}" class="space-y-5" novalidate>
        @csrf
        <x-isian.teks nama="username" label="Username" wajib autocomplete="username" autofocus />
        <x-isian.teks nama="password" label="Password" tipe="password" wajib autocomplete="current-password" />
        <x-isian.centang nama="ingat" label="Ingat saya" />
        <button type="submit" class="tombol-utama min-h-12 w-full text-base">
            Masuk <x-ikon nama="arrow-right" class="h-5 w-5" />
        </button>
    </form>

    <p class="mt-6 flex items-start gap-2 border-t border-garis pt-5 text-xs text-teks-sekunder">
        <x-ikon nama="shield-check" class="h-4 w-4 shrink-0 text-aksi" />
        <span>Khusus <strong class="text-teks">Sarpras</strong> dan <strong class="text-teks">Kepala Sekolah</strong>. Lupa password? Hubungi pengelola sistem sekolah.</span>
    </p>
</x-layouts.tamu>
