@extends('laporan.pdf._tata-letak')

@php $u = fn ($sen) => \App\Support\Uang::format($sen / 100); @endphp

@section('isi')
    <h2>Rekap per bulan</h2>
    <table class="data" style="width: 55%;">
        <thead><tr><th>Periode</th><th class="kanan">Jumlah aset</th><th class="kanan">Penyusutan</th></tr></thead>
        <tbody>
            @forelse ($data['rekap_periode'] as $bulan => $r)
                <tr><td>{{ $bulan }}</td><td class="kanan">{{ $r['jumlah_aset'] }}</td><td class="kanan">{{ $u($r['nilai_sen']) }}</td></tr>
            @empty
                <tr><td colspan="3">Tidak ada penyusutan pada periode ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr class="total"><td colspan="2">TOTAL</td><td class="kanan">{{ \App\Support\Uang::format($data['total']) }}</td></tr></tfoot>
    </table>

    <h2>Rincian per aset</h2>
    <table class="data">
        <thead>
            <tr><th>Periode</th><th>Kode</th><th>Nama aset</th><th class="kanan">Penyusutan</th><th class="kanan">Akumulasi</th><th class="kanan">Nilai buku</th></tr>
        </thead>
        <tbody>
            @forelse ($data['kelompok'] as $kategori => $k)
                <tr class="grup"><td colspan="6">{{ $kategori }}</td></tr>
                @foreach ($k['baris'] as $b)
                    <tr>
                        <td>{{ $b['periode'] }}</td><td>{{ $b['kode'] }}</td><td>{{ $b['nama'] }}</td>
                        <td class="kanan">{{ $u($b['nilai_sen']) }}</td><td class="kanan">{{ $u($b['akumulasi_sen']) }}</td><td class="kanan">{{ $u($b['buku_sen']) }}</td>
                    </tr>
                @endforeach
                <tr class="tebal"><td colspan="3" class="kanan">Subtotal {{ $kategori }}</td><td class="kanan">{{ $u($k['subtotal_sen']) }}</td><td colspan="2"></td></tr>
            @empty
                <tr><td colspan="6">Tidak ada penyusutan pada periode ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr class="total"><td colspan="3" class="kanan">TOTAL</td><td class="kanan">{{ \App\Support\Uang::format($data['total']) }}</td><td colspan="2"></td></tr></tfoot>
    </table>
@endsection
