@php
    $opsiAksi = $pilihanAksi->mapWithKeys(fn ($a) => [$a => str_replace('_', ' ', $a)])->all();
    $opsiPengguna = $pilihanPengguna->pluck('name', 'id')->all();
    $chip = \App\Support\FilterAktif::chip(request(), [
        'aksi' => ['Aksi', $opsiAksi],
        'pengguna' => ['Pengguna', $opsiPengguna],
    ], $periode);
    $difilter = $chip !== [] || request()->filled('cari');
@endphp

<x-layouts.app judul="Log aktivitas" :remah="[['label' => 'Laporan'], ['label' => 'Log aktivitas']]">
    <p class="rounded-md bg-informasi-latar px-4 py-3 text-sm text-informasi">
        <x-ikon nama="shield-check" class="mr-1 inline h-5 w-5" />
        Jejak audit hanya-baca untuk Kepala Sekolah: memantau pencatatan dan persetujuan oleh Sarpras (pengendalian pemisahan tugas).
    </p>

    <x-daftar.filter :aksi="route('log-aktivitas.index')" :chip="$chip" placeholderCari="Cari di deskripsi">
        <x-daftar.pilih nama="aksi" label="Aksi" :pilihan="$opsiAksi" />
        <x-daftar.pilih nama="pengguna" label="Pengguna" :pilihan="$opsiPengguna" />
        <x-daftar.periode :periode="$periode" />
    </x-daftar.filter>

    <x-daftar.tabel :data="$log" keterangan="Log aktivitas">
        <x-slot:kepala>
            <tr>
                <th scope="col" class="px-5 py-3 font-semibold">Waktu</th>
                <th scope="col" class="px-5 py-3 font-semibold">Pengguna</th>
                <th scope="col" class="px-5 py-3 font-semibold">Aksi</th>
                <th scope="col" class="px-5 py-3 font-semibold">Deskripsi</th>
                <th scope="col" class="px-5 py-3 font-semibold">Perubahan</th>
            </tr>
        </x-slot:kepala>

        @foreach ($log as $l)
            <tr class="align-top">
                <td class="whitespace-nowrap px-5 py-3">{{ $l->created_at->format('d-m-Y H:i:s') }}</td>
                <td class="px-5 py-3">{{ $l->user?->name ?? 'Sistem' }}</td>
                <td class="px-5 py-3">{{ str_replace('_', ' ', $l->aksi) }}</td>
                <td class="px-5 py-3">{{ $l->deskripsi }}</td>
                <td class="px-5 py-3">
                    @if ($l->data_baru || $l->data_lama)
                        <details>
                            <summary class="inline-flex min-h-11 cursor-pointer items-center text-aksi underline">Lihat</summary>
                            <dl class="mt-2 space-y-1 text-xs">
                                @foreach (array_keys(($l->data_baru ?? []) + ($l->data_lama ?? [])) as $kolom)
                                    <div>
                                        <dt class="inline font-semibold">{{ $kolom }}:</dt>
                                        <dd class="inline">
                                            @if ($l->data_lama !== null){{ json_encode($l->data_lama[$kolom] ?? null, JSON_UNESCAPED_UNICODE) }} → @endif
                                            {{ json_encode($l->data_baru[$kolom] ?? null, JSON_UNESCAPED_UNICODE) }}
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                        </details>
                    @else
                        —
                    @endif
                </td>
            </tr>
        @endforeach

        <x-slot:kosong>
            <x-daftar.kosong judul="Belum ada aktivitas" pesan="Aktivitas tercatat otomatis setiap kali data ditambah, diubah, dihapus, atau berubah status."
                             :difilter="$difilter" :aturUlang="route('log-aktivitas.index')" ikon="clipboard-document-list" />
        </x-slot:kosong>
    </x-daftar.tabel>
</x-layouts.app>
