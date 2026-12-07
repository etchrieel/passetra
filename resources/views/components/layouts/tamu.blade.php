@props(['judul', 'subjudul' => null, 'tampilkanJudul' => true])

@php
    $namaSekolah = config('passetra.sekolah.nama') ?: 'SMA Pasundan 4 Bandung';
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if ($ikonTab = \App\Support\LogoPassetra::url())
        <link rel="icon" href="{{ $ikonTab }}">
    @endif
    <title>{{ $judul }} · PASSETRA</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-aksi-tekan font-sans text-teks antialiased">
    {{-- Latar --}}
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
        <div class="absolute inset-0 bg-gradient-to-br from-merek via-aksi to-[#5c0d11]"></div>
        <svg class="absolute inset-0 h-full w-full opacity-[0.08]" xmlns="http://www.w3.org/2000/svg">
            <defs><pattern id="titik-latar" width="28" height="28" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.5" fill="white" /></pattern></defs>
            <rect width="100%" height="100%" fill="url(#titik-latar)" />
        </svg>
        <div class="absolute -left-40 -top-40 h-[36rem] w-[36rem] rounded-full bg-white/10 blur-3xl"></div>
        <div class="absolute -bottom-48 -right-32 h-[40rem] w-[40rem] rounded-full bg-black/25 blur-3xl"></div>
        <div class="absolute left-[8%] top-[18%] hidden h-48 w-48 rotate-12 rounded-[2.5rem] border border-white/15 md:block"></div>
        <div class="absolute bottom-[12%] right-[10%] hidden h-32 w-32 -rotate-12 rounded-[2rem] border border-white/15 md:block"></div>
        <div class="absolute right-[22%] top-[10%] hidden h-4 w-4 rounded-full bg-white/30 md:block"></div>
        <div class="absolute bottom-[22%] left-[18%] hidden h-3 w-3 rounded-full bg-white/30 md:block"></div>
    </div>

    <main id="konten-utama" class="relative flex min-h-screen flex-col items-center justify-center px-4 py-10">
        <div class="w-full max-w-md">
            <div class="kartu overflow-hidden shadow-2xl shadow-black/30">
                {{-- Kepala kartu: logo PASSETRA & identitas sekolah --}}
                <div class="flex flex-col items-center border-b border-garis bg-gradient-to-b from-sorot to-permukaan px-6 pb-6 pt-8 text-center sm:px-10">
                    <x-logo-passetra kelas="h-16 w-16" :teks="false" />
                    <p class="mt-3 text-2xl font-extrabold tracking-[0.18em]">PASSETRA</p>
                    <p class="mt-2 text-sm text-teks-sekunder">Sistem Manajemen Aset Sekolah</p>
                    <p class="mt-5 rounded-full bg-permukaan px-4 py-2 text-sm font-semibold shadow-sm ring-1 ring-garis-tegas">{{ $namaSekolah }}</p>
                </div>

                <div class="px-6 py-7 sm:px-10">
                    @if ($tampilkanJudul)
                        <div class="mb-5">
                            <h1 class="text-xl font-bold">{{ $judul }}</h1>
                            @if ($subjudul)
                                <p class="mt-1 text-sm text-teks-sekunder">{{ $subjudul }}</p>
                            @endif
                        </div>
                    @else
                        <h1 class="sr-only">{{ $judul }}</h1>
                    @endif

                    <x-notifikasi />
                    {{ $slot }}
                </div>
            </div>

            <p class="mt-6 text-center text-xs text-white/75">© {{ now()->year }} {{ $namaSekolah }} · PASSETRA</p>
        </div>
    </main>
    @livewireScripts
</body>
</html>
