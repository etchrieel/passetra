@props(['rekomendasi'])

{{-- Rincian skor penilai berbobot: setiap faktor menampilkan nilai, skor, bobot, kontribusi (angka + batang). --}}
<div class="space-y-3">
    <div class="flex flex-wrap items-center gap-3">
        <x-status :tampilan="$rekomendasi->hasil" />
        <span class="text-lg font-bold angka">Skor {{ number_format((float) $rekomendasi->skor, 1, ',', '.') }} / 100</span>
        <span class="text-sm text-teks-redup">Dihitung {{ $rekomendasi->created_at->format('d-m-Y H:i') }}</span>
    </div>
    <p class="text-sm">{{ $rekomendasi->alasan }}</p>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[540px] text-sm">
            <caption class="sr-only">Rincian skor per faktor</caption>
            <thead class="border-b border-garis text-left text-teks-sekunder">
                <tr>
                    <th scope="col" class="py-2 pr-4">Faktor</th>
                    <th scope="col" class="py-2 pr-4">Nilai</th>
                    <th scope="col" class="py-2 pr-4 text-right">Skor (0–100)</th>
                    <th scope="col" class="py-2 pr-4 text-right">Bobot</th>
                    <th scope="col" class="py-2 pr-4 text-right">Poin</th>
                    <th scope="col" class="w-36 py-2 sm:w-48"><span class="sr-only">Grafik poin</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-garis">
                @foreach ($rekomendasi->rincian as $f)
                    <tr class="align-top">
                        <th scope="row" class="py-2 pr-4 text-left font-semibold">
                            {{ $f['label'] }}
                            <p class="font-normal text-teks-sekunder">{{ $f['penjelasan'] }}</p>
                        </th>
                        <td class="py-2 pr-4">{{ $f['nilai_mentah'] }}</td>
                        <td class="py-2 pr-4 text-right angka">{{ number_format($f['skor'], 1, ',', '.') }}</td>
                        <td class="py-2 pr-4 text-right angka">{{ $f['bobot'] }}%</td>
                        <td class="py-2 pr-4 text-right font-semibold angka">{{ number_format($f['kontribusi'], 1, ',', '.') }}</td>
                        <td class="py-2" aria-hidden="true">
                            <div class="h-3 w-full rounded-full bg-netral-latar">
                                <div class="h-3 rounded-full bg-aksi" style="width: {{ min(100, $f['kontribusi'] / max(1, $f['bobot']) * 100) }}%"></div>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="text-xs text-teks-redup">
        Penilai berbobot deterministik (bukan layanan AI eksternal): data yang sama selalu menghasilkan skor yang sama.
        Ambang: ≥ {{ $rekomendasi->konfigurasi['ambang']['disarankan_dihapus'] }} disarankan dihapus,
        ≥ {{ $rekomendasi->konfigurasi['ambang']['dipertimbangkan'] }} dipertimbangkan. Keputusan akhir ada di Kepala Sekolah.
    </p>
</div>
