@extends('laporan.pdf._tata-letak')

@section('isi')
    <table class="data">
        <thead>
            <tr><th>Tanggal</th><th>No. jurnal / transaksi</th><th>Akun</th><th>Keterangan</th><th class="kanan">Debit</th><th class="kanan">Kredit</th></tr>
        </thead>
        <tbody>
            @forelse ($data['jurnal'] as $j)
                @foreach ($j->detail as $i => $d)
                    <tr>
                        <td>{{ $i === 0 ? $j->tanggal->format('d-m-Y') : '' }}</td>
                        <td>@if ($i === 0){{ $j->nomor }}<br><span class="catatan">{{ $j->nomor_sumber }}</span>@endif</td>
                        <td class="{{ (float) $d->kredit > 0 ? 'menjorok' : '' }}">{{ $d->akun?->kode }} {{ $d->akun?->nama }}</td>
                        <td>{{ $d->keterangan }}</td>
                        <td class="kanan">{{ (float) $d->debit > 0 ? \App\Support\Uang::format($d->debit) : '' }}</td>
                        <td class="kanan">{{ (float) $d->kredit > 0 ? \App\Support\Uang::format($d->kredit) : '' }}</td>
                    </tr>
                @endforeach
            @empty
                <tr><td colspan="6">Tidak ada jurnal yang diposting pada periode ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="total">
                <td colspan="4" class="kanan">TOTAL ({{ $data['jurnal']->count() }} jurnal)</td>
                <td class="kanan">{{ \App\Support\Uang::format($data['total_debit']) }}</td>
                <td class="kanan">{{ \App\Support\Uang::format($data['total_kredit']) }}</td>
            </tr>
        </tfoot>
    </table>
    @if ($data['jumlah_draf'] > 0)
        <p class="catatan">Catatan: {{ $data['jumlah_draf'] }} jurnal Draf pada periode ini tidak dicantumkan karena akunnya belum diatur.</p>
    @endif
@endsection
