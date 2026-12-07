<?php

namespace App\Exports;

use App\Support\Kop;
use App\Support\Uang;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Berkas Excel laporan (satu atau beberapa lembar). Nilai uang = angka.
 */
class LaporanExcel implements WithMultipleSheets
{
    /** @param  array<int, TabelExcel>  $lembar */
    private function __construct(private readonly array $lembar) {}

    public function sheets(): array
    {
        return $this->lembar;
    }

    /** @return array<int, string> */
    private static function kepala(string $judul, string $periode, ?string $nomor = null): array
    {
        return array_values(array_filter([
            Kop::namaSekolah(),
            $judul,
            $nomor ? 'Nomor: '.$nomor : null,
            'Periode: '.$periode,
            'Dicetak: '.now()->format('d-m-Y H:i'),
        ]));
    }

    private static function angka(int $sen): float
    {
        return round($sen / 100, 2);
    }

    public static function nilaiAset(array $data, string $periode): self
    {
        $baris = [];
        foreach ($data['kelompok'] as $kategori => $k) {
            foreach ($k['baris'] as $b) {
                $baris[] = [
                    $b['kode'], $b['nama'], $kategori, $b['ruangan'], $b['tanggal_perolehan'], $b['kondisi'], $b['status'],
                    self::angka($b['perolehan_sen']), self::angka($b['susut_periode_sen']), self::angka($b['akumulasi_sen']), self::angka($b['buku_sen']),
                ];
            }
            $baris[] = ['', 'Subtotal '.$kategori, '', '', '', '', '',
                (float) $k['subtotal']['perolehan'], (float) $k['subtotal']['susut_periode'], (float) $k['subtotal']['akumulasi'], (float) $k['subtotal']['buku']];
        }

        $t = $data['total'];

        return new self([new TabelExcel(
            'Nilai aset',
            self::kepala('Laporan Nilai Aset', $periode),
            ['Kode', 'Nama aset', 'Kategori', 'Ruangan', 'Tgl perolehan', 'Kondisi', 'Status', 'Nilai perolehan', 'Penyusutan periode', 'Akumulasi penyusutan', 'Nilai buku'],
            $baris,
            [7, 8, 9, 10],
            [['', 'TOTAL', '', '', '', '', '', (float) $t['perolehan'], (float) $t['susut_periode'], (float) $t['akumulasi'], (float) $t['buku']]],
        )]);
    }

    public static function jurnalUmum(array $data, string $periode): self
    {
        $baris = [];
        foreach ($data['jurnal'] as $j) {
            foreach ($j->detail as $i => $d) {
                $baris[] = [
                    $i === 0 ? $j->tanggal->format('d-m-Y') : '',
                    $i === 0 ? $j->nomor : '',
                    $i === 0 ? $j->nomor_sumber : '',
                    $d->akun?->kode,
                    ((float) $d->kredit > 0 ? '    ' : '').$d->akun?->nama,
                    $d->keterangan,
                    (float) $d->debit ?: null,
                    (float) $d->kredit ?: null,
                ];
            }
        }

        return new self([new TabelExcel(
            'Jurnal umum',
            self::kepala('Laporan Jurnal Umum', $periode),
            ['Tanggal', 'No. jurnal', 'No. transaksi', 'Kode akun', 'Nama akun', 'Keterangan', 'Debit', 'Kredit'],
            $baris,
            [6, 7],
            [['', '', '', '', 'TOTAL', '', (float) $data['total_debit'], (float) $data['total_kredit']]],
        )]);
    }

    public static function penyusutan(array $data, string $periode): self
    {
        $baris = [];
        foreach ($data['kelompok'] as $kategori => $k) {
            foreach ($k['baris'] as $b) {
                $baris[] = [$b['periode'], $b['kode'], $b['nama'], $kategori,
                    self::angka($b['nilai_sen']), self::angka($b['akumulasi_sen']), self::angka($b['buku_sen'])];
            }
            $baris[] = ['', '', 'Subtotal '.$kategori, '', self::angka($k['subtotal_sen']), null, null];
        }

        $rekap = [];
        foreach ($data['rekap_periode'] as $periodeBulan => $r) {
            $rekap[] = [$periodeBulan, $r['jumlah_aset'], self::angka($r['nilai_sen'])];
        }

        return new self([
            new TabelExcel(
                'Penyusutan',
                self::kepala('Laporan Penyusutan Aset', $periode),
                ['Periode', 'Kode', 'Nama aset', 'Kategori', 'Penyusutan', 'Akumulasi', 'Nilai buku'],
                $baris,
                [4, 5, 6],
                [['', '', 'TOTAL', '', (float) $data['total'], null, null]],
            ),
            new TabelExcel(
                'Rekap per periode',
                self::kepala('Rekap Penyusutan per Periode', $periode),
                ['Periode', 'Jumlah aset', 'Total penyusutan'],
                $rekap,
                [2],
                [['TOTAL', null, (float) $data['total']]],
            ),
        ]);
    }

    public static function manajemenAset(array $data, string $periode, string $nomor): self
    {
        $kepala = self::kepala('Laporan Manajemen Aset', $periode, $nomor);
        $a = $data['aset'];

        $ringkasan = [];
        foreach ($a['per_status'] as $status => $jumlah) {
            $ringkasan[] = ['Status', $status, $jumlah];
        }
        foreach ($a['per_kondisi'] as $kondisi => $jumlah) {
            $ringkasan[] = ['Kondisi', $kondisi, $jumlah];
        }

        $kategori = array_map(fn ($k) => [$k['kategori'], $k['jumlah'], self::angka($k['perolehan_sen'])], $a['per_kategori']->all());

        $peminjaman = array_map(fn ($r) => [$r['jenis'], $r['transaksi'], $r['aset'], $r['peminjam'], $r['dikembalikan'], $r['dipinjam'], $r['terlambat'], $r['ditolak']],
            $data['peminjaman']['rekap']->all());

        $terlambat = $data['peminjaman']['terlambat']->map(fn ($p) => [
            $p->nomor, $p->peminjam->nama, $p->peminjam->jenis->label(), $p->tanggal_jatuh_tempo->format('d-m-Y'), $p->hariTerlambat(), $p->aset->pluck('kode')->implode(', '),
        ])->all();

        $kegiatan = array_merge(
            array_map(fn ($r) => ['Pengadaan', $r['status'], $r['jumlah'], self::angka($r['nilai_sen'])], $data['pengadaan']['per_status']->all()),
            collect($data['perbaikan']['per_status'])->map(fn ($n, $s) => ['Perbaikan', $s, $n, null])->values()->all(),
            [['Perbaikan', 'Total biaya', null, self::angka($data['perbaikan']['biaya_sen'])]],
            collect($data['penghapusan']['per_status'])->map(fn ($n, $s) => ['Penghapusan', $s, $n, null])->values()->all(),
            [['Penghapusan', 'Nilai buku dihapus', null, self::angka($data['penghapusan']['nilai_buku_sen'])]],
        );

        return new self([
            new TabelExcel('Ringkasan aset', $kepala, ['Kelompok', 'Keterangan', 'Jumlah aset'], $ringkasan),
            new TabelExcel('Aset per kategori', $kepala, ['Kategori', 'Jumlah aset', 'Nilai perolehan'], $kategori, [2],
                [['TOTAL', $a['jumlah'], self::angka($a['total_perolehan_sen'])]]),
            new TabelExcel('Peminjaman per jenis', $kepala,
                ['Jenis peminjam', 'Transaksi', 'Aset dipinjam', 'Peminjam', 'Dikembalikan', 'Masih dipinjam', 'Terlambat', 'Ditolak'], $peminjaman),
            new TabelExcel('Peminjaman terlambat', $kepala, ['Nomor', 'Peminjam', 'Jenis', 'Jatuh tempo', 'Hari terlambat', 'Aset'], $terlambat),
            new TabelExcel('Kegiatan', $kepala, ['Transaksi', 'Status / keterangan', 'Jumlah', 'Nilai'], $kegiatan, [3]),
        ]);
    }

    /** Dipakai di nama berkas. */
    public static function namaBerkas(string $dasar, string $periode, string $ekstensi): string
    {
        return $dasar.'-'.preg_replace('/[^0-9A-Za-z\-]+/', '-', $periode).'.'.$ekstensi;
    }

    public static function uang(float|int|string $nilai): string
    {
        return Uang::format($nilai);
    }
}
