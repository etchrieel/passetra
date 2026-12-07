{{-- Tata letak PDF (DomPDF): A4 potret, kop sekolah, judul, periode, isi, tanda tangan opsional. --}}
@php
    $logo = \App\Support\Kop::logoDataUri();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judul }}</title>
    <style>
        @page { margin: 1.6cm 1.4cm 1.8cm 1.4cm; }
        * { font-family: 'DejaVu Sans', sans-serif; }
        body { font-size: 8.5pt; color: #111827; background: #FFFFFF; }
        @if (! empty($pratinjau)) body { margin: 1.4cm 1.2cm; font-size: 9pt; } @endif
        .kop { width: 100%; border-bottom: 3px double #111827; padding-bottom: 6px; margin-bottom: 12px; }
        .kop td { vertical-align: middle; }
        .kop .logo { width: 62px; }
        .kop .logo img { width: 56px; }
        .kop .nama { font-size: 14pt; font-weight: bold; letter-spacing: .5px; }
        .kop .alamat { font-size: 8pt; color: #4B5563; }
        .kop .garis-merek { width: 6px; background: #ED1B24; }
        h1 { font-size: 12pt; text-align: center; margin: 0 0 2px; text-transform: uppercase; }
        .sub { text-align: center; font-size: 8.5pt; color: #4B5563; margin-bottom: 12px; }
        h2 { font-size: 10pt; margin: 14px 0 6px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th, table.data td { border: 0.6px solid #858D99; padding: 3px 5px; vertical-align: top; }
        table.data thead th { background: #F5F6F8; text-align: left; }
        table.data thead { display: table-header-group; }
        .kanan, table.data th.kanan, table.data td.kanan { text-align: right; white-space: nowrap; }
        .tebal { font-weight: bold; }
        .grup td, .grup th { background: #FFF2F3; font-weight: bold; }
        .total td, .total th { font-weight: bold; border-top: 1.4px solid #111827; }
        .menjorok { padding-left: 16px !important; }
        .catatan { font-size: 7.5pt; color: #4B5563; margin-top: 6px; }
        .ttd { width: 100%; margin-top: 28px; page-break-inside: avoid; }
        .ttd td { width: 50%; text-align: center; vertical-align: top; }
        .ttd .ruang { height: 58px; }
        .ttd .nama { font-weight: bold; text-decoration: underline; }
        .ringkas td { border: none; padding: 1px 6px 1px 0; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            @if ($logo)
                <td class="logo"><img src="{{ $logo }}" alt="Logo sekolah"></td>
            @else
                <td class="garis-merek"></td>
            @endif
            <td style="padding-left: 10px;">
                <div class="nama">{{ \App\Support\Kop::namaSekolah() }}</div>
                @if (\App\Support\Kop::alamat())<div class="alamat">{{ \App\Support\Kop::alamat() }}</div>@endif
                <div class="alamat">PASSETRA — Sistem Manajemen Aset Sekolah</div>
            </td>
        </tr>
    </table>

    <h1>{{ $judul }}</h1>
    <div class="sub">
        @if (! empty($nomor))Nomor: {{ $nomor }}<br>@elseif (! empty($pratinjau))Nomor: (diberikan saat dicetak)<br>@endif
        Periode: {{ $periode->label() }} · Dicetak {{ now()->translatedFormat('d F Y H:i') }}
    </div>

    @yield('isi')

    @if (! empty($penandaTangan))
        <table class="ttd">
            <tr>
                <td>
                    Mengetahui,<br>Kepala Sekolah
                    <div class="ruang"></div>
                    <div class="nama">{{ $penandaTangan['kepala_sekolah'] ?? '................................' }}</div>
                    NIP/NIY. ..............................
                </td>
                <td>
                    {{ \App\Support\Kop::kota() }}, {{ now()->translatedFormat('d F Y') }}<br>Petugas Sarana &amp; Prasarana
                    <div class="ruang"></div>
                    <div class="nama">{{ $penandaTangan['sarpras'] ?? '................................' }}</div>
                    NIP/NIY. ..............................
                </td>
            </tr>
        </table>
    @endif
</body>
</html>
