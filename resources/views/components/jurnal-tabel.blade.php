@props([
    'baris',               {{-- koleksi JurnalDetail ATAU array pratinjau [akun, dibutuhkan, keterangan, debit, kredit] --}}
    'keterangan' => 'Baris jurnal',
    'ringkas' => false,    {{-- kolom samping sempit: tanpa kolom keterangan (prototipe) --}}
])

@php
    $daftar = collect($baris)->map(function ($b) {
        if ($b instanceof \App\Models\JurnalDetail) {
            return [
                'akun' => $b->akun?->label,
                'dibutuhkan' => $b->akun_yang_dibutuhkan,
                'keterangan' => $b->keterangan,
                'debit' => (float) $b->debit,
                'kredit' => (float) $b->kredit,
            ];
        }

        return $b;
    });
    $totalDebit = $daftar->sum('debit');
    $totalKredit = $daftar->sum('kredit');
    $seimbang = round($totalDebit, 2) === round($totalKredit, 2);
    $angka = fn ($n) => $ringkas ? number_format($n, 0, ',', '.') : \App\Support\Uang::format($n);
@endphp

<div class="overflow-x-auto">
    <table class="w-full text-sm">
        <caption class="sr-only">{{ $keterangan }}</caption>
        <thead class="kepala-tabel border-y border-garis text-left">
            <tr>
                <th scope="col" class="py-2 pl-3 pr-3">Akun</th>
                @unless ($ringkas)<th scope="col" class="py-2 pr-3">Keterangan</th>@endunless
                <th scope="col" class="py-2 pr-3 text-right">Debit{{ $ringkas ? ' (Rp)' : '' }}</th>
                <th scope="col" class="py-2 pr-3 text-right">Kredit{{ $ringkas ? ' (Rp)' : '' }}</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-garis">
            @foreach ($daftar as $b)
                <tr class="align-top {{ $b['akun'] ? '' : 'bg-sorot' }}">
                    <td class="py-2.5 pl-3 pr-3 {{ $b['kredit'] > 0 ? 'pl-7' : '' }}">
                        @if ($b['akun'])
                            @php [$kode, $nama] = array_pad(explode(' — ', $b['akun'], 2), 2, ''); @endphp
                            <span class="kode block text-[11px] text-teks-redup">{{ $kode }}</span>
                            <span class="block font-semibold leading-snug">{{ $nama }}</span>
                        @else
                            <span class="flex items-start gap-1 font-semibold text-bahaya">
                                <x-ikon nama="exclamation-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
                                <span>Belum diatur: {{ $b['dibutuhkan'] }}</span>
                            </span>
                        @endif
                    </td>
                    @unless ($ringkas)<td class="py-2.5 pr-3 text-teks-sekunder">{{ $b['keterangan'] ?? '—' }}</td>@endunless
                    <td class="angka whitespace-nowrap py-2.5 pr-3 text-right">{{ $b['debit'] > 0 ? $angka($b['debit']) : '—' }}</td>
                    <td class="angka whitespace-nowrap py-2.5 pr-3 text-right">{{ $b['kredit'] > 0 ? $angka($b['kredit']) : '—' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot class="border-t border-garis-tegas font-bold">
            <tr>
                <th scope="row" @unless ($ringkas) colspan="2" @endunless class="py-2.5 pl-3 pr-3 text-left">
                    Total
                    @if ($seimbang)
                        <span class="ml-1 inline-flex items-center gap-1 text-xs font-semibold text-berhasil"><x-ikon nama="check-circle" class="h-4 w-4" />Seimbang</span>
                    @else
                        <span class="ml-1 inline-flex items-center gap-1 text-xs font-semibold text-bahaya"><x-ikon nama="x-circle" class="h-4 w-4" />Tidak seimbang</span>
                    @endif
                </th>
                <td class="angka whitespace-nowrap py-2.5 pr-3 text-right">{{ $angka($totalDebit) }}</td>
                <td class="angka whitespace-nowrap py-2.5 pr-3 text-right">{{ $angka($totalKredit) }}</td>
            </tr>
        </tfoot>
    </table>
</div>
