<?php

namespace App\Livewire;

use App\Livewire\Concerns\AmbilGalatSesi;
use App\Models\KategoriAset;
use App\Models\Pengadaan;
use App\Models\Ruangan;
use App\Models\SumberDana;
use App\Support\Uang;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Formulir pengadaan bertabel baris. Barang berbeda = baris berbeda; barang
 * sama = satu baris dengan jumlah > 1. Subtotal, total, dan kecukupan saldo
 * dihitung langsung. Simpan = POST biasa ke PengadaanController
 * (validasi di PengadaanRequest).
 */
class FormPengadaan extends Component
{
    use AmbilGalatSesi;

    public ?int $pengadaanId = null;

    public string $tanggal = '';

    public string $unit_pemohon = '';

    public string $keperluan = '';

    public string $sumber_dana_id = '';

    public string $nama_penyedia = '';

    public string $catatan = '';

    /** @var array<int, array<string, mixed>> */
    public array $baris = [];

    public function mount(?Pengadaan $pengadaan = null): void
    {
        $pengadaan = $pengadaan?->exists ? $pengadaan : null;
        $this->pengadaanId = $pengadaan?->id;

        $tanggalAwal = (string) old('tanggal', $pengadaan?->tanggal?->format('d-m-Y') ?? now()->format('d-m-Y'));
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggalAwal, $m)) {
            $tanggalAwal = "{$m[3]}-{$m[2]}-{$m[1]}";
        }
        $this->tanggal = $tanggalAwal;
        $this->unit_pemohon = (string) old('unit_pemohon', $pengadaan?->unit_pemohon ?? '');
        $this->keperluan = (string) old('keperluan', $pengadaan?->keperluan ?? '');
        $this->sumber_dana_id = (string) old('sumber_dana_id', $pengadaan?->sumber_dana_id ?? '');
        $this->nama_penyedia = (string) old('nama_penyedia', $pengadaan?->nama_penyedia ?? '');
        $this->catatan = (string) old('catatan', $pengadaan?->catatan ?? '');

        $lama = old('baris');
        if (is_array($lama)) {
            // Isian pengguna menimpa nilai bawaan (bukan sebaliknya).
            $this->baris = array_values(array_map(
                fn ($b) => array_merge($this->barisKosong(), array_map(fn ($v) => (string) $v, (array) $b)),
                $lama
            ));
        } elseif ($pengadaan) {
            $this->baris = $pengadaan->detail->map(fn ($d) => [
                'kategori_aset_id' => (string) $d->kategori_aset_id,
                'ruangan_id' => (string) ($d->ruangan_id ?? ''),
                'nama_barang' => $d->nama_barang,
                'merek' => (string) $d->merek,
                'spesifikasi' => (string) $d->spesifikasi,
                'jumlah' => (string) $d->jumlah,
                'harga_satuan' => (string) $d->harga_satuan,
                'umur_ekonomis_tahun' => $d->umur_ekonomis_bulan ? (string) (int) round($d->umur_ekonomis_bulan / 12) : '',
                'nilai_residu_satuan' => (string) $d->nilai_residu_satuan,
            ])->all();
        }

        if ($this->baris === []) {
            $this->baris[] = $this->barisKosong();
        }

        $this->ambilGalatSesi();
    }

    public function tambahBaris(): void
    {
        $this->baris[] = $this->barisKosong();
    }

    /** Kategori dipilih → umur ekonomis kosong diisi default kategori (isian wajib bila disusutkan). */
    public function updatedBaris(mixed $nilai, string $kunci): void
    {
        if (! preg_match('/^(\d+)\.kategori_aset_id$/', $kunci, $m)) {
            return;
        }
        $kategori = KategoriAset::query()->find((int) $nilai);
        if ($kategori?->disusutkan && $kategori->umur_ekonomis_bulan && ($this->baris[$m[1]]['umur_ekonomis_tahun'] ?? '') === '') {
            $this->baris[$m[1]]['umur_ekonomis_tahun'] = (string) (int) round($kategori->umur_ekonomis_bulan / 12);
        }
    }

    public function hapusBaris(int $indeks): void
    {
        unset($this->baris[$indeks]);
        $this->baris = array_values($this->baris);

        if ($this->baris === []) {
            $this->baris[] = $this->barisKosong();
        }
        $this->resetErrorBag();
    }

    public function subtotal(int $indeks): float
    {
        $b = $this->baris[$indeks] ?? [];

        return Uang::keSen(is_numeric($b['harga_satuan'] ?? null) ? $b['harga_satuan'] : 0)
            * max(0, (int) ($b['jumlah'] ?? 0)) / 100;
    }

    #[Computed]
    public function total(): float
    {
        $total = 0.0;
        foreach (array_keys($this->baris) as $i) {
            $total += $this->subtotal($i);
        }

        return round($total, 2);
    }

    #[Computed]
    public function jumlahUnit(): int
    {
        return (int) array_sum(array_map(fn ($b) => max(0, (int) ($b['jumlah'] ?? 0)), $this->baris));
    }

    #[Computed]
    public function sumberDana(): ?SumberDana
    {
        return $this->sumber_dana_id !== '' ? SumberDana::query()->find((int) $this->sumber_dana_id) : null;
    }

    #[Computed]
    public function kategori()
    {
        return KategoriAset::query()->aktif()->orderBy('nama')->get();
    }

    #[Computed]
    public function ruangan()
    {
        return Ruangan::query()->aktif()->orderBy('nama')->get();
    }

    #[Computed]
    public function pilihanSumberDana()
    {
        return SumberDana::query()->aktif()->orderBy('nama')->get();
    }

    /** Tombol −/+ jumlah pada baris (prototipe). */
    public function ubahJumlah(int $indeks, int $selisih): void
    {
        if (! isset($this->baris[$indeks])) {
            return;
        }

        $this->baris[$indeks]['jumlah'] = (string) max(1, min(1000, (int) $this->baris[$indeks]['jumlah'] + $selisih));
        $this->resetErrorBag("baris.{$indeks}.jumlah");
    }

    /** Perbaikan cepat "saldo tidak cukup": ganti ke sumber dana lain yang saldonya cukup. */
    public function pakaiSumberDana(int $id): void
    {
        $this->sumber_dana_id = (string) $id;
        unset($this->sumberDana);
        $this->resetErrorBag('sumber_dana_id');
    }

    public function saldoKurang(): bool
    {
        return $this->sumberDana !== null && Uang::keSen($this->total) > Uang::keSen($this->sumberDana->saldo);
    }

    /** Sumber dana aktif lain yang saldonya mencukupi total saat ini. */
    #[Computed]
    public function alternatifDana()
    {
        return $this->pilihanSumberDana
            ->reject(fn (SumberDana $sd) => (string) $sd->id === $this->sumber_dana_id)
            ->filter(fn (SumberDana $sd) => $sd->cukupUntuk($this->total))
            ->sortByDesc(fn (SumberDana $sd) => (float) $sd->saldo)
            ->values();
    }

    /**
     * Pratinjau jurnal saat pengadaan Sudah dibayar: Dr Aset tetap per kategori, Kr Bank sumber dana.
     *
     * @return array<int, array<string, mixed>>
     */
    #[Computed]
    public function pratinjauJurnal(): array
    {
        $perKategori = [];
        foreach (array_keys($this->baris) as $i) {
            $id = (int) ($this->baris[$i]['kategori_aset_id'] ?? 0);
            if ($id && $this->subtotal($i) > 0) {
                $perKategori[$id] = ($perKategori[$id] ?? 0) + $this->subtotal($i);
            }
        }

        if ($perKategori === []) {
            return [];
        }

        $kategori = KategoriAset::query()->with('akunAset')->whereIn('id', array_keys($perKategori))->get()->keyBy('id');
        $baris = [];
        foreach ($perKategori as $id => $nilai) {
            $k = $kategori->get($id);
            $baris[] = [
                'akun' => $k?->akunAset?->label,
                'dibutuhkan' => 'akun aset tetap kategori "'.$k?->nama.'"',
                'keterangan' => 'Perolehan '.$k?->nama,
                'debit' => $nilai,
                'kredit' => 0,
            ];
        }

        $sd = $this->sumberDana;
        $baris[] = [
            'akun' => $sd?->akunBank?->label,
            'dibutuhkan' => $sd ? 'akun bank/kas sumber dana "'.$sd->nama.'"' : 'sumber dana (belum dipilih)',
            'keterangan' => $sd ? 'Dibayar dari '.$sd->nama : null,
            'debit' => 0,
            'kredit' => $this->total,
        ];

        return $baris;
    }

    public function render(): View
    {
        return view('livewire.form-pengadaan', [
            'aksi' => $this->pengadaanId
                ? route('transaksi.pengadaan.update', $this->pengadaanId)
                : route('transaksi.pengadaan.store'),
            'nomor' => $this->pengadaanId ? \App\Models\Pengadaan::query()->whereKey($this->pengadaanId)->value('nomor') : null,
        ]);
    }

    /** @return array<string, string> */
    private function barisKosong(): array
    {
        return [
            'kategori_aset_id' => '',
            'ruangan_id' => '',
            'nama_barang' => '',
            'merek' => '',
            'spesifikasi' => '',
            'jumlah' => '1',
            'harga_satuan' => '',
            'umur_ekonomis_tahun' => '',
            'nilai_residu_satuan' => '0',
        ];
    }
}
