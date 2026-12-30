<?php

namespace App\Services;

use App\Models\Penomoran;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Penomoran otomatis berdasarkan config('passetra.penomoran').
 *
 * Nomor urut diambil dari tabel `penomoran` dengan lockForUpdate() di dalam
 * transaksi basis data, sehingga dua pengguna yang menyimpan bersamaan tidak
 * pernah mendapat nomor yang sama. Bila dipanggil di dalam DB::transaction
 * transaksi sumber, kunci baris bertahan sampai transaksi itu selesai dan
 * nomor ikut dibatalkan bila transaksi gagal.
 *
 * Catatan: kelas ini dibuat lebih awal (Tahap 1) karena DemoSeeder memerlukannya.
 */
class PenomoranService
{
    private const ROMAWI = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    /**
     * Ambil nomor berikutnya.
     *
     * @param  string  $jenis  kunci di config('passetra.penomoran'), mis. 'pengadaan'
     * @param  CarbonInterface|null  $tanggal  tanggal transaksi (menentukan {TAHUN}/{BULAN} dan periode reset)
     * @param  array<string, string>  $token  token tambahan, mis. ['KATEGORI' => 'ELK']
     */
    public function berikutnya(string $jenis, ?CarbonInterface $tanggal = null, array $token = []): string
    {
        $konfigurasi = $this->konfigurasi($jenis);
        $tanggal = $tanggal ? Carbon::instance($tanggal) : Carbon::now();
        $kunci = $this->kunci($konfigurasi, $tanggal, $token);

        return DB::transaction(function () use ($jenis, $kunci, $konfigurasi, $tanggal, $token) {
            Penomoran::query()->createOrFirst(
                ['jenis' => $jenis, 'kunci' => $kunci],
                ['nomor_terakhir' => 0]
            );

            /** @var Penomoran $baris */
            $baris = Penomoran::query()
                ->where('jenis', $jenis)
                ->where('kunci', $kunci)
                ->lockForUpdate()
                ->firstOrFail();

            $baris->nomor_terakhir = $baris->nomor_terakhir + 1;
            $baris->save();

            return $this->format($konfigurasi, $tanggal, $baris->nomor_terakhir, $token);
        });
    }

    /**
     * Ambil nomor urut terkecil yang belum dipakai pada daftar nomor periode terkait.
     * Bila nomor terakhir (atau di tengah) baru saja dihapus, nomor tersebut dipakai ulang.
     *
     * @param  iterable<int, string>  $nomorTerpakai
     * @param  array<string, string>  $token
     */
    public function berikutnyaTanpaLoncat(
        string $jenis,
        ?CarbonInterface $tanggal,
        iterable $nomorTerpakai,
        array $token = [],
    ): string {
        $konfigurasi = $this->konfigurasi($jenis);
        $tanggal = $tanggal ? Carbon::instance($tanggal) : Carbon::now();
        $kunci = $this->kunci($konfigurasi, $tanggal, $token);

        return DB::transaction(function () use ($jenis, $kunci, $konfigurasi, $tanggal, $nomorTerpakai, $token) {
            Penomoran::query()->createOrFirst(
                ['jenis' => $jenis, 'kunci' => $kunci],
                ['nomor_terakhir' => 0]
            );

            /** @var Penomoran $baris */
            $baris = Penomoran::query()
                ->where('jenis', $jenis)
                ->where('kunci', $kunci)
                ->lockForUpdate()
                ->firstOrFail();

            $urutanTerpakai = $this->kumpulkanUrutan($konfigurasi, $nomorTerpakai);
            $dipilih = 1;
            foreach ($urutanTerpakai as $angka) {
                if ($angka === $dipilih) {
                    $dipilih++;
                } elseif ($angka > $dipilih) {
                    break;
                }
            }

            $maks = $urutanTerpakai === [] ? $dipilih : max($dipilih, max($urutanTerpakai));
            $baris->nomor_terakhir = $maks;
            $baris->save();

            return $this->format($konfigurasi, $tanggal, $dipilih, $token);
        });
    }

    /**
     * Selaraskan nomor_terakhir di tabel penomoran dengan nomor terbesar yang masih ada
     * (dipanggil setelah data dihapus agar pencacah tidak melompat).
     *
     * @param  iterable<int, string>  $nomorTerpakai
     * @param  array<string, string>  $token
     */
    public function selaraskan(
        string $jenis,
        ?CarbonInterface $tanggal,
        iterable $nomorTerpakai,
        array $token = [],
    ): void {
        $konfigurasi = $this->konfigurasi($jenis);
        $tanggal = $tanggal ? Carbon::instance($tanggal) : Carbon::now();
        $kunci = $this->kunci($konfigurasi, $tanggal, $token);

        DB::transaction(function () use ($jenis, $kunci, $konfigurasi, $nomorTerpakai) {
            $baris = Penomoran::query()
                ->where('jenis', $jenis)
                ->where('kunci', $kunci)
                ->lockForUpdate()
                ->first();

            if (! $baris) {
                return;
            }

            $urutanTerpakai = $this->kumpulkanUrutan($konfigurasi, $nomorTerpakai);
            $baris->nomor_terakhir = $urutanTerpakai === [] ? 0 : max($urutanTerpakai);
            $baris->save();
        });
    }

    /**
     * Siapkan baris pencacah untuk periode berjalan (dipakai DatabaseSeeder).
     * Idempotent: tidak mengubah nomor_terakhir bila baris sudah ada.
     */
    public function siapkanBaris(string $jenis, ?CarbonInterface $tanggal = null): ?Penomoran
    {
        $konfigurasi = $this->konfigurasi($jenis);

        // Pencacah per kategori dibuat saat kategori pertama kali dipakai.
        if (! empty($konfigurasi['per_kategori'])) {
            return null;
        }

        $tanggal = $tanggal ? Carbon::instance($tanggal) : Carbon::now();

        return Penomoran::query()->firstOrCreate(
            ['jenis' => $jenis, 'kunci' => $this->kunci($konfigurasi, $tanggal, [])],
            ['nomor_terakhir' => 0]
        );
    }

    /** @return array<int, string> */
    public function daftarJenis(): array
    {
        return array_keys(config('passetra.penomoran', []));
    }

    /** @return array<string, mixed> */
    private function konfigurasi(string $jenis): array
    {
        $konfigurasi = config("passetra.penomoran.{$jenis}");

        if (! is_array($konfigurasi) || empty($konfigurasi['format'])) {
            throw new InvalidArgumentException(
                "Format penomoran \"{$jenis}\" belum diatur. Tambahkan pengaturannya di config/passetra.php bagian 'penomoran'."
            );
        }

        return $konfigurasi;
    }

    /**
     * @param  array<string, mixed>  $konfigurasi
     * @param  array<string, string>  $token
     */
    private function kunci(array $konfigurasi, Carbon $tanggal, array $token): string
    {
        $periode = match ($konfigurasi['reset'] ?? 'tahunan') {
            'bulanan' => $tanggal->format('Y-m'),
            'tidak_pernah' => '-',
            default => $tanggal->format('Y'),
        };

        if (! empty($konfigurasi['per_kategori'])) {
            $kategori = $token['KATEGORI'] ?? null;
            if ($kategori === null || $kategori === '') {
                throw new InvalidArgumentException(
                    'Kode kategori aset wajib diisi untuk membuat kode aset. Isi kode pada master Kategori aset terlebih dahulu.'
                );
            }

            return $kategori.'|'.$periode;
        }

        return $periode;
    }

    /**
     * @param  array<string, mixed>  $konfigurasi
     * @param  array<string, string>  $token
     */
    private function format(array $konfigurasi, Carbon $tanggal, int $nomor, array $token): string
    {
        $pengganti = array_merge([
            '{PREFIX}' => (string) ($konfigurasi['prefix'] ?? ''),
            '{TAHUN}' => $tanggal->format('Y'),
            '{BULAN}' => $tanggal->format('m'),
            '{ROMAWI}' => self::ROMAWI[(int) $tanggal->format('n')],
            '{NOMOR}' => str_pad((string) $nomor, (int) ($konfigurasi['panjang'] ?? 4), '0', STR_PAD_LEFT),
        ], collect($token)->mapWithKeys(fn ($nilai, $nama) => ['{'.$nama.'}' => (string) $nilai])->all());

        return strtr((string) $konfigurasi['format'], $pengganti);
    }

    /**
     * Ekstrak daftar angka urut unik yang terurut menaik dari nomor-nomor yang sudah ada.
     *
     * @param  array<string, mixed>  $konfigurasi
     * @param  iterable<int, string>  $nomorTerpakai
     * @return array<int, int>
     */
    private function kumpulkanUrutan(array $konfigurasi, iterable $nomorTerpakai): array
    {
        $pola = preg_quote((string) $konfigurasi['format'], '/');
        $pola = strtr($pola, [
            preg_quote('{PREFIX}', '/') => preg_quote((string) ($konfigurasi['prefix'] ?? ''), '/'),
            preg_quote('{TAHUN}', '/') => '\d{4}',
            preg_quote('{BULAN}', '/') => '\d{2}',
            preg_quote('{ROMAWI}', '/') => '(?:I|II|III|IV|V|VI|VII|VIII|IX|X|XI|XII)',
            preg_quote('{KATEGORI}', '/') => '[^\/\.]+',
            preg_quote('{NOMOR}', '/') => '(?<nomor>\d+)',
        ]);
        $regex = '/^'.$pola.'$/';

        $hasil = [];
        foreach ($nomorTerpakai as $nomor) {
            if (preg_match($regex, (string) $nomor, $m) && isset($m['nomor'])) {
                $angka = (int) $m['nomor'];
                if ($angka > 0) {
                    $hasil[$angka] = $angka;
                }
            }
        }

        ksort($hasil);

        return array_values($hasil);
    }
}
