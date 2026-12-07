@php
    $sumber = $jurnal->sumber;
    $urlSumber = match (true) {
        $sumber instanceof \App\Models\Pengadaan => route('transaksi.pengadaan.show', $sumber),
        $sumber instanceof \App\Models\Perbaikan => route('transaksi.perbaikan.show', $sumber),
        $sumber instanceof \App\Models\Penghapusan => route('transaksi.penghapusan.show', $sumber),
        $sumber instanceof \App\Models\Penyusutan => route('transaksi.penyusutan.index', ['periode' => $sumber->periode, 'cari' => $sumber->aset?->kode]),
        default => null,
    };
@endphp

<x-layouts.app :judul="'Jurnal '.$jurnal->nomor"
               :remah="[['label' => 'Laporan'], ['label' => 'Daftar jurnal', 'url' => route('jurnal.index')], ['label' => $jurnal->nomor]]">
    <x-slot:aksi>
        <x-status :tampilan="$jurnal->status" class="text-sm" />
        @can('perbaruiDraf', $jurnal)
            <x-tombol-konfirmasi :aksi="route('jurnal.perbarui-draf', $jurnal)" varian="sekunder" ikon="arrow-path" label="Periksa ulang & posting"
                                 pesan="Susun ulang jurnal dari akun terbaru dan posting bila sudah lengkap?" />
        @endcan
    </x-slot:aksi>

    @if ($jurnal->status === \App\Enums\StatusJurnal::Draf)
        <p role="status" class="flex gap-2 rounded-md bg-peringatan-latar px-4 py-3 text-sm text-peringatan">
            <x-ikon nama="exclamation-triangle" class="h-5 w-5 shrink-0" />
            <span>Jurnal Draf belum masuk laporan keuangan aset karena {{ implode('; ', $jurnal->akunBelumDiatur()) ?: 'akun belum lengkap' }} belum diatur.</span>
        </p>
    @endif

    <x-kartu judul="Data jurnal">
        <x-rincian :data="[
            'Tanggal' => $jurnal->tanggal->format('d-m-Y'),
            'Jenis' => $jurnal->jenis->label(),
            'Keterangan' => $jurnal->keterangan,
            'Dibentuk oleh' => $jurnal->dibuatOleh?->name ?? 'Sistem (terjadwal)',
            'Diposting' => $jurnal->diposting_at?->format('d-m-Y H:i'),
        ]">
            <x-rincian-item label="Transaksi sumber">
                @if ($urlSumber)
                    <a href="{{ $urlSumber }}" class="tautan">{{ $jurnal->nomor_sumber }}</a>
                @else
                    {{ $jurnal->nomor_sumber ?? '—' }}
                @endif
            </x-rincian-item>
        </x-rincian>
    </x-kartu>

    <x-kartu judul="Baris jurnal">
        <x-jurnal-tabel :baris="$jurnal->detail" :keterangan="'Baris jurnal '.$jurnal->nomor" />
    </x-kartu>
</x-layouts.app>
