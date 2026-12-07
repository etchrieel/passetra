@extends('laporan.pdf._tata-letak')

@php
    $u = fn ($sen) => \App\Support\Uang::format($sen / 100);
    $a = $data['aset'];

    // DITETAPKAN (dosen): baris bernilai 0 tidak dicetak; bagian yang seluruhnya kosong
    // cukup berisi satu kalimat keterangan.
    $perStatus = collect($a['per_status'])->filter(fn ($n) => $n > 0);
    $perKondisi = collect($a['per_kondisi'])->filter(fn ($n) => $n > 0);
    $perKategori = collect($a['per_kategori'])->filter(fn ($k) => $k['jumlah'] > 0);
    $rekapPinjam = collect($data['peminjaman']['rekap'])->filter(fn ($r) => $r['transaksi'] > 0);

    // Bagian E: hanya baris yang punya jumlah/nilai.
    $barisE = collect();
    foreach ($data['pengadaan']['per_status'] as $r) {
        if ($r['jumlah'] > 0) {
            $barisE->push(['Pengadaan', $r['status'], $r['jumlah'], $r['nilai_sen'] > 0 ? $u($r['nilai_sen']) : '', false]);
        }
    }
    foreach ($data['perbaikan']['per_status'] as $s => $n) {
        if ($n > 0) {
            $barisE->push(['Perbaikan', $s, $n, '', false]);
        }
    }
    if ($data['perbaikan']['biaya_sen'] > 0) {
        $barisE->push(['Perbaikan', 'Total biaya perbaikan', '', $u($data['perbaikan']['biaya_sen']), true]);
    }
    foreach ($data['penghapusan']['per_status'] as $s => $n) {
        if ($n > 0) {
            $barisE->push(['Penghapusan', $s, $n, '', false]);
        }
    }
    if ($data['penghapusan']['nilai_buku_sen'] > 0) {
        $barisE->push(['Penghapusan', 'Nilai buku aset yang dihapus', '', $u($data['penghapusan']['nilai_buku_sen']), true]);
    }
@endphp

@section('isi')
    <h2>A. Ringkasan aset (posisi akhir periode)</h2>
    <table class="data">
        <thead><tr><th>Uraian</th><th class="kanan">Jumlah</th></tr></thead>
        <tbody>
            <tr class="tebal"><td>Aset aktif (belum dihapus)</td><td class="kanan">{{ $a['jumlah'] }}</td></tr>
            @foreach ($perStatus as $status => $n)
                <tr><td class="menjorok">Status {{ $status }}</td><td class="kanan">{{ $n }}</td></tr>
            @endforeach
            @foreach ($perKondisi as $kondisi => $n)
                <tr><td class="menjorok">Kondisi {{ $kondisi }}</td><td class="kanan">{{ $n }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <h2>B. Aset per kategori</h2>
    @if ($perKategori->isEmpty())
        <p>Belum ada aset.</p>
    @else
        <table class="data">
            <thead><tr><th>Kategori</th><th class="kanan">Jumlah aset</th><th class="kanan">Nilai perolehan</th></tr></thead>
            <tbody>
                @foreach ($perKategori as $k)
                    <tr><td>{{ $k['kategori'] }}</td><td class="kanan">{{ $k['jumlah'] }}</td><td class="kanan">{{ $u($k['perolehan_sen']) }}</td></tr>
                @endforeach
            </tbody>
            <tfoot><tr class="total"><td>TOTAL</td><td class="kanan">{{ $a['jumlah'] }}</td><td class="kanan">{{ $u($a['total_perolehan_sen']) }}</td></tr></tfoot>
        </table>
    @endif

    <h2>C. Rekap peminjaman per jenis peminjam{{ $data['peminjaman']['jumlah'] > 0 ? ' ('.$data['peminjaman']['jumlah'].' transaksi)' : '' }}</h2>
    @if ($rekapPinjam->isEmpty())
        <p>Tidak ada peminjaman dalam periode ini.</p>
    @else
        <table class="data">
            <thead>
                <tr><th>Jenis peminjam</th><th class="kanan">Transaksi</th><th class="kanan">Aset</th><th class="kanan">Peminjam</th><th class="kanan">Dikembalikan</th><th class="kanan">Masih dipinjam</th><th class="kanan">Terlambat</th><th class="kanan">Ditolak</th></tr>
            </thead>
            <tbody>
                @foreach ($rekapPinjam as $r)
                    <tr>
                        <td>{{ $r['jenis'] }}</td>
                        @foreach (['transaksi', 'aset', 'peminjam', 'dikembalikan', 'dipinjam', 'terlambat', 'ditolak'] as $kolom)
                            <td class="kanan {{ $kolom === 'terlambat' ? 'tebal' : '' }}">{{ $r[$kolom] > 0 ? $r[$kolom] : '' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>D. Peminjaman terlambat (per tanggal cetak)</h2>
    @if ($data['peminjaman']['terlambat']->isEmpty())
        <p>Tidak ada peminjaman yang terlambat.</p>
    @else
        <table class="data">
            <thead><tr><th>Nomor</th><th>Peminjam</th><th>Jatuh tempo</th><th class="kanan">Terlambat</th><th>Aset</th></tr></thead>
            <tbody>
                @foreach ($data['peminjaman']['terlambat'] as $p)
                    <tr>
                        <td>{{ $p->nomor }}</td><td>{{ $p->peminjam->nama }} ({{ $p->peminjam->jenis->label() }})</td>
                        <td>{{ $p->tanggal_jatuh_tempo->format('d-m-Y') }}</td><td class="kanan">{{ $p->hariTerlambat() }} hari</td><td>{{ $p->aset->pluck('kode')->implode(', ') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>E. Pengadaan, perbaikan, dan penghapusan dalam periode</h2>
    @if ($barisE->isEmpty())
        <p>Tidak ada pengadaan, perbaikan, maupun penghapusan dalam periode ini.</p>
    @else
        <table class="data">
            <thead><tr><th>Transaksi</th><th>Status / uraian</th><th class="kanan">Jumlah</th><th class="kanan">Nilai</th></tr></thead>
            <tbody>
                @foreach ($barisE as [$transaksi, $uraian, $jumlah, $nilai, $tebal])
                    <tr class="{{ $tebal ? 'tebal' : '' }}"><td>{{ $transaksi }}</td><td>{{ $uraian }}</td><td class="kanan">{{ $jumlah }}</td><td class="kanan">{{ $nilai }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
