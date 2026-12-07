@php
    $posisiAlur = match ($perbaikan->status) {
        \App\Enums\StatusPerbaikan::Dilaporkan => 0,
        \App\Enums\StatusPerbaikan::DikirimKeTeknisi => 2,
        default => ($perbaikan->jurnal || (float) $perbaikan->biaya === 0.0) ? 4 : 3,
    };
    $selesaikan = auth()->user()->can('selesaikan', $perbaikan);
    $tidakDapat = $perbaikan->status === \App\Enums\StatusPerbaikan::TidakDapatDiperbaiki;
@endphp

<x-layouts.app :judul="$selesaikan ? 'Selesaikan perbaikan' : 'Perbaikan '.$perbaikan->nomor"
               :deskripsi="$selesaikan ? 'Biaya perbaikan langsung dicatat ke jurnal secara otomatis — Anda tidak perlu menulis jurnal sendiri.' : $perbaikan->aset->kode.' – '.$perbaikan->aset->nama"
               :remah="[['label' => 'Transaksi'], ['label' => 'Perbaikan', 'url' => route('transaksi.perbaikan.index')], ['label' => $perbaikan->nomor]]">
    <x-slot:aksi>
        <x-status :tampilan="$perbaikan->status" />
        @can('update', $perbaikan)
            <a href="{{ route('transaksi.perbaikan.edit', $perbaikan) }}" class="tombol-sekunder">Ubah</a>
        @endcan
        @can('delete', $perbaikan)
            <x-tombol-konfirmasi :aksi="route('transaksi.perbaikan.destroy', $perbaikan)" metode="DELETE" varian="bahaya" label="Hapus"
                                 :pesan="'Hapus laporan perbaikan '.$perbaikan->nomor.'?'" />
        @endcan
    </x-slot:aksi>

    <x-alur :posisi="$posisiAlur" :langkah="[
        ['judul' => 'Dilaporkan', 'keterangan' => $perbaikan->tanggal_lapor->translatedFormat('d M Y').($perbaikan->pelapor ? ' · '.$perbaikan->pelapor : '')],
        ['judul' => 'Dikirim ke teknisi', 'keterangan' => $perbaikan->tanggal_kirim?->translatedFormat('d M Y') ?? 'Belum dikirim'],
        ['judul' => $tidakDapat ? 'Tidak dapat diperbaiki' : 'Selesai diperbaiki', 'keterangan' => $perbaikan->tanggal_selesai?->translatedFormat('d M Y') ?? 'Isi hasil di bawah'],
        ['judul' => 'Jurnal tercatat', 'keterangan' => $perbaikan->jurnal ? 'Jurnal '.$perbaikan->jurnal->status->label() : ((float) $perbaikan->biaya === 0.0 && $perbaikan->tanggal_selesai ? 'Tanpa biaya, tanpa jurnal' : 'Otomatis setelah simpan')],
    ]" />

    @if ($selesaikan)
        <livewire:form-selesaikan-perbaikan :perbaikan="$perbaikan" />
    @endif

    @can('kirim', $perbaikan)
        <x-kartu judul="Kirim ke teknisi" ikon="truck" keterangan="Status aset menjadi Dalam perbaikan. Aset yang sedang dipinjam harus dikembalikan dulu.">
            <form method="POST" action="{{ route('transaksi.perbaikan.kirim', $perbaikan) }}" novalidate class="grid grid-cols-1 gap-4 md:grid-cols-3">
                @csrf
                <x-isian.teks nama="nama_teknisi" label="Nama teknisi / bengkel" wajib petunjuk="Teks bebas, mis. CV Optik Medika Bandung." />
                <x-isian.teks nama="tanggal_kirim" label="Tanggal kirim" tipe="date" :nilai="now()->toDateString()" wajib />
                <div class="flex items-end">
                    <button type="submit" class="tombol-utama"><x-ikon nama="truck" class="h-5 w-5" /> Kirim ke teknisi</button>
                </div>
            </form>
        </x-kartu>
    @endcan

    <x-kartu judul="Data perbaikan" ikon="wrench-screwdriver">
        <x-rincian :data="[
            'Tanggal lapor' => $perbaikan->tanggal_lapor->format('d-m-Y'),
            'Pelapor' => $perbaikan->pelapor,
            'Teknisi / bengkel' => $perbaikan->nama_teknisi,
            'Tanggal kirim' => $perbaikan->tanggal_kirim?->format('d-m-Y'),
            'Tanggal selesai' => $perbaikan->tanggal_selesai?->format('d-m-Y'),
            'Sumber dana' => $perbaikan->sumberDana?->nama,
            'Dicatat oleh' => $perbaikan->dibuatOleh?->name,
        ]">
            <x-rincian-item label="Aset">
                <a href="{{ route('master.aset.show', $perbaikan->aset) }}" class="tautan">{{ $perbaikan->aset->kode }} – {{ $perbaikan->aset->nama }}</a>
            </x-rincian-item>
            <x-rincian-item label="Status aset saat ini"><x-status :tampilan="$perbaikan->aset->status" /></x-rincian-item>
            <x-rincian-item label="Biaya"><x-uang :nilai="$perbaikan->biaya" /></x-rincian-item>
            @if ($perbaikan->kondisi_setelah)
                <x-rincian-item label="Kondisi setelah"><x-status :tampilan="$perbaikan->kondisi_setelah" /></x-rincian-item>
            @endif
        </x-rincian>
        <p class="mt-4 text-sm"><span class="text-teks-sekunder">Keluhan:</span> {{ $perbaikan->keluhan }}</p>
        @if ($perbaikan->hasil)
            <p class="mt-1 text-sm"><span class="text-teks-sekunder">Hasil:</span> {{ $perbaikan->hasil }}</p>
        @endif
    </x-kartu>

    @if ($perbaikan->jurnal)
        <x-kartu :judul="'Jurnal '.$perbaikan->jurnal->nomor" ikon="bolt">
            <x-slot:aksi>
                <x-status :tampilan="$perbaikan->jurnal->status" />
                @can('perbaruiDraf', $perbaikan->jurnal)
                    <x-tombol-konfirmasi :aksi="route('jurnal.perbarui-draf', $perbaikan->jurnal)" varian="sekunder" label="Periksa ulang & posting"
                                         pesan="Susun ulang jurnal dari akun terbaru dan posting bila sudah lengkap?" />
                @endcan
            </x-slot:aksi>
            @if ($perbaikan->jurnal->status === \App\Enums\StatusJurnal::Draf)
                <p class="mb-3 flex gap-2 rounded-lg bg-peringatan-latar px-4 py-3 text-sm text-peringatan">
                    <x-ikon nama="exclamation-triangle" class="h-5 w-5 shrink-0" />
                    <span>Jurnal masih Draf karena {{ implode('; ', $perbaikan->jurnal->akunBelumDiatur()) }} belum diatur. Atur akunnya di Master data; jurnal diposting otomatis setelah akun disimpan.</span>
                </p>
            @endif
            <x-jurnal-tabel :baris="$perbaikan->jurnal->detail" />
        </x-kartu>
    @endif
</x-layouts.app>
