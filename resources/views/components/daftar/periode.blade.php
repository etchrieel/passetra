@props(['periode'])

{{-- Filter periode: rentang tanggal + pilihan cepat. Pilihan cepat diutamakan bila diisi. --}}
<div class="w-full sm:w-auto">
    <label for="isian-periode-cepat" class="label">Pilihan cepat</label>
    <select id="isian-periode-cepat" name="periode_cepat" class="isian">
        <option value="">— Rentang manual —</option>
        @foreach (\App\Support\FilterPeriode::PILIHAN_CEPAT as $nilai => $teks)
            <option value="{{ $nilai }}" @selected($periode->cepat === $nilai)>{{ $teks }}</option>
        @endforeach
    </select>
</div>
<div class="w-full sm:w-auto">
    <label for="isian-dari" class="label">Dari tanggal</label>
    <input id="isian-dari" type="date" name="dari" value="{{ $periode->cepat ? '' : $periode->dari }}" class="isian">
</div>
<div class="w-full sm:w-auto">
    <label for="isian-sampai" class="label">Sampai tanggal</label>
    <input id="isian-sampai" type="date" name="sampai" value="{{ $periode->cepat ? '' : $periode->sampai }}" class="isian">
</div>
