<?php

namespace App\Services;

use App\Enums\HasilRekomendasi;
use App\Models\Aset;
use App\Models\RekomendasiPenghapusan;
use App\Models\User;
use App\Support\Uang;
use InvalidArgumentException;

/**
 * Fitur "AI" penghapusan: PENILAI BERBOBOT DETERMINISTIK.
 *
 * Tidak memanggil layanan AI eksternal dan tidak memakai model machine
 * learning. Data yang sama selalu menghasilkan skor yang sama. Setiap skor
 * disertai rincian per faktor dan kalimat alasan. Hanya saran; keputusan
 * akhir ada di Kepala Sekolah.
 *
 * Lima faktor (skor 0–100, makin tinggi = makin layak dihapus), dibobot
 * sesuai config('passetra.penilaian_penghapusan.bobot'):
 *   kondisi, umur vs umur ekonomis, biaya perbaikan, nilai buku, frekuensi pemakaian.
 */
class PenilaiPenghapusanService
{
    private const LABEL = [
        'kondisi' => 'Kondisi fisik',
        'umur' => 'Umur dibanding umur ekonomis',
        'biaya_perbaikan' => 'Biaya perbaikan',
        'nilai_buku' => 'Nilai buku tersisa',
        'frekuensi_pemakaian' => 'Frekuensi pemakaian',
    ];

    /** Hitung dan simpan rekomendasi untuk satu aset. */
    public function nilai(Aset $aset, ?User $oleh = null): RekomendasiPenghapusan
    {
        $hasil = $this->hitung($aset);

        return RekomendasiPenghapusan::create([
            'aset_id' => $aset->id,
            'skor' => $hasil['skor'],
            'hasil' => $hasil['hasil'],
            'rincian' => $hasil['rincian'],
            'alasan' => $hasil['alasan'],
            'konfigurasi' => $hasil['konfigurasi'],
            'dihitung_oleh' => $oleh?->id,
        ]);
    }

    /**
     * Hitung tanpa menyimpan.
     *
     * @return array{skor: float, hasil: HasilRekomendasi, rincian: array<string, array<string, mixed>>, alasan: string, konfigurasi: array<string, mixed>}
     */
    public function hitung(Aset $aset): array
    {
        $konfigurasi = config('passetra.penilaian_penghapusan');
        $bobot = $konfigurasi['bobot'];

        if (array_sum($bobot) !== 100) {
            throw new InvalidArgumentException(
                'Jumlah bobot penilaian penghapusan harus 100. Periksa config/passetra.php bagian penilaian_penghapusan.bobot.'
            );
        }

        $faktor = [
            'kondisi' => $this->faktorKondisi($aset, $konfigurasi['faktor']['kondisi']),
            'umur' => $this->faktorUmur($aset, $konfigurasi['faktor']['umur']),
            'biaya_perbaikan' => $this->faktorBiayaPerbaikan($aset, $konfigurasi['faktor']['biaya_perbaikan']),
            'nilai_buku' => $this->faktorNilaiBuku($aset),
            'frekuensi_pemakaian' => $this->faktorFrekuensi($aset, $konfigurasi['faktor']['frekuensi_pemakaian']),
        ];

        $rincian = [];
        $total = 0.0;

        foreach ($faktor as $kunci => $f) {
            $skor = round(max(0.0, min(100.0, $f['skor'])), 2);
            $kontribusi = round($skor * $bobot[$kunci] / 100, 2);
            $total += $kontribusi;

            $rincian[$kunci] = [
                'label' => self::LABEL[$kunci],
                'nilai_mentah' => $f['nilai_mentah'],
                'skor' => $skor,
                'bobot' => $bobot[$kunci],
                'kontribusi' => $kontribusi,
                'penjelasan' => $f['penjelasan'],
            ];
        }

        $total = round(min(100.0, $total), 2);
        $hasil = HasilRekomendasi::dariSkor($total);

        return [
            'skor' => $total,
            'hasil' => $hasil,
            'rincian' => $rincian,
            'alasan' => $this->susunAlasan($total, $hasil, $rincian),
            'konfigurasi' => [
                'versi' => $konfigurasi['versi'],
                'bobot' => $bobot,
                'faktor' => $konfigurasi['faktor'],
                'ambang' => $konfigurasi['ambang'],
            ],
        ];
    }

    /* ------------------------------------------------------------------ */

    /** @return array{skor: float, nilai_mentah: string, penjelasan: string} */
    private function faktorKondisi(Aset $aset, array $cfg): array
    {
        $skor = (float) ($cfg[$aset->kondisi->value] ?? 0);

        return [
            'skor' => $skor,
            'nilai_mentah' => $aset->kondisi->label(),
            'penjelasan' => 'Kondisi aset tercatat "'.$aset->kondisi->label().'".',
        ];
    }

    /** @return array{skor: float, nilai_mentah: string, penjelasan: string} */
    private function faktorUmur(Aset $aset, array $cfg): array
    {
        $umur = $aset->umurBulan();
        $ekonomis = (int) $aset->umur_ekonomis_bulan;

        if ($ekonomis <= 0) {
            return [
                'skor' => 0.0,
                'nilai_mentah' => $umur.' bulan',
                'penjelasan' => 'Aset tidak memiliki umur ekonomis (tidak disusutkan), sehingga faktor umur tidak menambah skor.',
            ];
        }

        $rasio = $umur / $ekonomis;
        $skor = $rasio / (float) $cfg['rasio_penuh'] * 100;

        return [
            'skor' => $skor,
            'nilai_mentah' => $umur.' dari '.$ekonomis.' bulan',
            'penjelasan' => 'Umur aset '.$umur.' bulan atau '.number_format($rasio * 100, 0, ',', '.').'% dari umur ekonomis '.$ekonomis.' bulan.',
        ];
    }

    /** @return array{skor: float, nilai_mentah: string, penjelasan: string} */
    private function faktorBiayaPerbaikan(Aset $aset, array $cfg): array
    {
        $biaya = $aset->totalBiayaPerbaikan();
        $perolehan = (float) $aset->nilai_perolehan;

        if ($perolehan <= 0) {
            return ['skor' => 0.0, 'nilai_mentah' => Uang::format($biaya), 'penjelasan' => 'Nilai perolehan 0, sehingga rasio biaya perbaikan tidak dapat dihitung.'];
        }

        $rasio = $biaya / $perolehan;

        return [
            'skor' => $rasio / (float) $cfg['rasio_penuh'] * 100,
            'nilai_mentah' => Uang::format($biaya),
            'penjelasan' => 'Total biaya perbaikan '.Uang::format($biaya).' atau '.number_format($rasio * 100, 1, ',', '.')
                .'% dari nilai perolehan; skor penuh bila mencapai '.number_format((float) $cfg['rasio_penuh'] * 100, 0).'%.',
        ];
    }

    /** @return array{skor: float, nilai_mentah: string, penjelasan: string} */
    private function faktorNilaiBuku(Aset $aset): array
    {
        $perolehan = (float) $aset->nilai_perolehan;
        $buku = $aset->nilaiBuku();

        if ($perolehan <= 0) {
            return ['skor' => 0.0, 'nilai_mentah' => Uang::format($buku), 'penjelasan' => 'Nilai perolehan 0, sehingga faktor nilai buku tidak menambah skor.'];
        }

        $sisa = $buku / $perolehan;

        return [
            'skor' => (1 - $sisa) * 100,
            'nilai_mentah' => Uang::format($buku),
            'penjelasan' => 'Nilai buku tersisa '.number_format($sisa * 100, 1, ',', '.').'% dari nilai perolehan.',
        ];
    }

    /** @return array{skor: float, nilai_mentah: string, penjelasan: string} */
    private function faktorFrekuensi(Aset $aset, array $cfg): array
    {
        $bulan = (int) $cfg['bulan_terakhir'];
        $penuh = max(1, (int) $cfg['jumlah_penuh']);
        $jumlah = $aset->frekuensiPeminjaman($bulan);

        return [
            'skor' => 100 - ($jumlah / $penuh * 100),
            'nilai_mentah' => $jumlah.' kali',
            'penjelasan' => 'Dipinjam '.$jumlah.' kali dalam '.$bulan.' bulan terakhir; '.$penuh.' kali dianggap pemakaian penuh (skor 0).',
        ];
    }

    /** @param  array<string, array<string, mixed>>  $rincian */
    private function susunAlasan(float $skor, HasilRekomendasi $hasil, array $rincian): string
    {
        $urut = $rincian;
        uasort($urut, fn ($a, $b) => $b['kontribusi'] <=> $a['kontribusi']);
        $teratas = array_slice($urut, 0, 2);

        $bagian = array_map(
            fn ($f) => mb_strtolower($f['label']).' ('.number_format($f['kontribusi'], 1, ',', '.').' poin)',
            array_values($teratas)
        );

        return 'Skor '.number_format($skor, 1, ',', '.').' dari 100 → '.$hasil->label().'. '
            .'Penyumbang terbesar: '.implode(' dan ', $bagian).'. '
            .'Ini hanya saran; keputusan akhir ada di Kepala Sekolah.';
    }
}
