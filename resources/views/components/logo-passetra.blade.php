@props(['kelas' => 'h-11 w-11', 'teks' => true])

{{-- Logo PASSETRA asli dari public/images/logo-passetra.(png|webp|jpg|svg), ditampilkan apa adanya.
     Bila berkas belum ada, hanya tulisan merek yang tampil. --}}
@php $berkas = \App\Support\LogoPassetra::berkas(); @endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-3']) }}>
    @if ($berkas)
        <img src="{{ asset($berkas) }}?v={{ filemtime(public_path($berkas)) }}" alt="{{ $teks ? '' : 'PASSETRA' }}" class="{{ $kelas }} shrink-0 object-contain">
    @endif
    @if ($teks)
        <span class="text-2xl font-extrabold tracking-[0.18em] text-teks">PASSETRA</span>
    @endif
</span>
