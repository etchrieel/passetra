@extends('laporan.pdf._tata-letak')

@php $u = fn ($sen) => \App\Support\Uang::format($sen / 100); @endphp

@section('isi')
    <p class="catatan" style="margin-top:0">Posisi per {{ \Illuminate\Support\Carbon::parse($periode->sampai)->translatedFormat('d F Y') }}. Aset yang sudah dihapus sebelum tanggal tersebut tidak ditampilkan.</p>
    <table class="data">
        <thead>
            <tr>
                <th>Kode</th><th>Nama aset</th><th>Tgl perolehan</th>
                <th class="kanan">Nilai perolehan</th><th class="kanan">Penyusutan periode</th><th class="kanan">Akumulasi</th><th class="kanan">Nilai buku</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($data['kelompok'] as $kategori => $k)
                <tr class="grup"><td colspan="7">{{ $kategori }}</td></tr>
                @foreach ($k['baris'] as $b)
                    <tr>
                        <td>{{ $b['kode'] }}</td><td>{{ $b['nama'] }}</td><td>{{ $b['tanggal_perolehan'] }}</td>
                        <td class="kanan">{{ $u($b['perolehan_sen']) }}</td><td class="kanan">{{ $u($b['susut_periode_sen']) }}</td>
                        <td class="kanan">{{ $u($b['akumulasi_sen']) }}</td><td class="kanan">{{ $u($b['buku_sen']) }}</td>
                    </tr>
                @endforeach
                <tr class="tebal">
                    <td colspan="3" class="kanan">Subtotal {{ $kategori }}</td>
                    <td class="kanan">{{ \App\Support\Uang::format($k['subtotal']['perolehan']) }}</td>
                    <td class="kanan">{{ \App\Support\Uang::format($k['subtotal']['susut_periode']) }}</td>
                    <td class="kanan">{{ \App\Support\Uang::format($k['subtotal']['akumulasi']) }}</td>
                    <td class="kanan">{{ \App\Support\Uang::format($k['subtotal']['buku']) }}</td>
                </tr>
            @empty
                <tr><td colspan="7">Tidak ada aset pada periode ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="total">
                <td colspan="3" class="kanan">TOTAL ({{ $data['jumlah'] }} aset)</td>
                <td class="kanan">{{ \App\Support\Uang::format($data['total']['perolehan']) }}</td>
                <td class="kanan">{{ \App\Support\Uang::format($data['total']['susut_periode']) }}</td>
                <td class="kanan">{{ \App\Support\Uang::format($data['total']['akumulasi']) }}</td>
                <td class="kanan">{{ \App\Support\Uang::format($data['total']['buku']) }}</td>
            </tr>
        </tfoot>
    </table>
@endsection
