<?php

namespace App\Livewire;

use App\Enums\JenisPeminjam;
use App\Livewire\Concerns\AmbilGalatSesi;
use App\Models\Aset;
use App\Models\Peminjam;
use App\Models\Peminjaman;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Throwable;

/**
 * Formulir peminjaman: pilih jenis peminjam (siswa / guru / tenaga
 * kependidikan) → cari & pilih peminjam → tanggal (batas lama pinjam
 * ditampilkan) → tambahkan aset ke tabel baris. Daftar aset yang ditawarkan
 * hanya aset yang tidak bentrok tanggal dan boleh dipinjam.
 * Simpan = POST biasa ke PeminjamanController (validasi di PeminjamanRequest).
 */
class FormPeminjaman extends Component
{
    use AmbilGalatSesi;

    public ?int $peminjamanId = null;

    public string $jenis = 'siswa';

    public string $cariPeminjam = '';

    public string $peminjam_id = '';

    public string $penanggung_jawab_id = '';

    public string $keperluan = '';

    public string $tanggal_pengajuan = '';

    public string $tanggal_pinjam = '';

    public string $tanggal_jatuh_tempo = '';

    public string $cariAset = '';

    /** @var array<int, int> */
    public array $aset_ids = [];

    public function mount(?Peminjaman $peminjaman = null, ?int $peminjamAwal = null): void
    {
        $peminjaman = $peminjaman?->exists ? $peminjaman : null;
        $this->peminjamanId = $peminjaman?->id;

        $hariIni = now()->toDateString();
        $this->peminjam_id = (string) old('peminjam_id', $peminjaman?->peminjam_id ?? $peminjamAwal ?? '');
        $this->penanggung_jawab_id = (string) old('penanggung_jawab_id', $peminjaman?->penanggung_jawab_id ?? '');
        $this->keperluan = (string) old('keperluan', $peminjaman?->keperluan ?? '');
        $this->tanggal_pengajuan = (string) old('tanggal_pengajuan', $peminjaman?->tanggal_pengajuan?->toDateString() ?? $hariIni);
        $this->tanggal_pinjam = (string) old('tanggal_pinjam', $peminjaman?->tanggal_pinjam?->toDateString() ?? $hariIni);
        $this->tanggal_jatuh_tempo = (string) old('tanggal_jatuh_tempo', $peminjaman?->tanggal_jatuh_tempo?->toDateString() ?? $hariIni);
        $this->aset_ids = array_map('intval', (array) old('aset_ids', $peminjaman?->detail->pluck('aset_id')->all() ?? []));

        if ($this->peminjamTerpilih) {
            $this->jenis = $this->peminjamTerpilih->jenis->value;
        }

        $this->ambilGalatSesi();
    }

    public function updatedJenis(): void
    {
        // Ganti jenis → peminjam & penanggung jawab dipilih ulang.
        $this->peminjam_id = '';
        $this->penanggung_jawab_id = '';
        $this->cariPeminjam = '';
        unset($this->peminjamTerpilih);
    }

    public function pilihPeminjam(int $id): void
    {
        $this->peminjam_id = (string) $id;
        $this->cariPeminjam = '';
        unset($this->peminjamTerpilih);
        $this->resetErrorBag('peminjam_id');
    }

    public function gantiPeminjam(): void
    {
        $this->peminjam_id = '';
        unset($this->peminjamTerpilih);
    }

    public function tambahAset(int $id): void
    {
        if (! in_array($id, $this->aset_ids, true)) {
            $this->aset_ids[] = $id;
        }
        $this->resetErrorBag('aset_ids');
    }

    public function hapusAset(int $id): void
    {
        $this->aset_ids = array_values(array_filter($this->aset_ids, fn ($a) => $a !== $id));
    }

    #[Computed]
    public function jenisEnum(): JenisPeminjam
    {
        return JenisPeminjam::tryFrom($this->jenis) ?? JenisPeminjam::Siswa;
    }

    #[Computed]
    public function peminjamTerpilih(): ?Peminjam
    {
        return $this->peminjam_id !== '' ? Peminjam::query()->find((int) $this->peminjam_id) : null;
    }

    #[Computed]
    public function hasilCariPeminjam()
    {
        if (mb_strlen(trim($this->cariPeminjam)) < 2) {
            return collect();
        }

        return Peminjam::query()->aktif()->jenis($this->jenisEnum)->cari($this->cariPeminjam)->orderBy('nama')->limit(8)->get();
    }

    #[Computed]
    public function guru()
    {
        return Peminjam::query()->guru()->aktif()->orderBy('nama')->get();
    }

    #[Computed]
    public function lamaMaksimal(): ?int
    {
        $maks = config('passetra.peminjaman.lama_pinjam_maksimal_hari.'.$this->jenisEnum->value);

        return $maks === null ? null : (int) $maks;
    }

    #[Computed]
    public function batasJatuhTempo(): ?string
    {
        if (! $this->lamaMaksimal || ! $this->tanggalSah($this->tanggal_pinjam)) {
            return null;
        }

        return Carbon::parse($this->tanggal_pinjam)->addDays($this->lamaMaksimal - 1)->toDateString();
    }

    #[Computed]
    public function asetTerpilih()
    {
        return Aset::query()->with('kategori')->whereIn('id', $this->aset_ids)->get()
            ->sortBy(fn ($a) => array_search($a->id, $this->aset_ids, true))->values();
    }

    #[Computed]
    public function asetTersedia()
    {
        if (! $this->tanggalSah($this->tanggal_pinjam) || ! $this->tanggalSah($this->tanggal_jatuh_tempo)
            || $this->tanggal_jatuh_tempo < $this->tanggal_pinjam) {
            return collect();
        }

        return Aset::query()
            ->with(['kategori', 'ruangan'])
            ->bolehDipinjam($this->jenisEnum)
            ->bebasPadaRentang($this->tanggal_pinjam, $this->tanggal_jatuh_tempo, $this->peminjamanId)
            ->whereNotIn('id', $this->aset_ids)
            ->cari($this->cariAset)
            ->orderBy('kode')
            ->limit(10)
            ->get();
    }

    /**
     * Prototipe S13: bila pencarian tidak menemukan aset tersedia, tampilkan
     * aset serupa yang tidak tersedia beserta alasannya.
     *
     * @return \Illuminate\Support\Collection<int, array{aset: Aset, alasan: string, nada: string}>
     */
    #[Computed]
    public function asetTidakTersedia()
    {
        if (mb_strlen(trim($this->cariAset)) < 2 || $this->asetTersedia->isNotEmpty()) {
            return collect();
        }

        return Aset::query()->with('kategori')
            ->where('status', '!=', \App\Enums\StatusAset::Dihapus->value)
            ->whereNotIn('id', $this->aset_ids)
            ->cari($this->cariAset)
            ->orderBy('kode')
            ->limit(5)
            ->get()
            ->map(function (Aset $a) {
                $bentrok = \App\Models\Peminjaman::query()->aktif()
                    ->bertumpuk($this->tanggal_pinjam ?: now()->toDateString(), $this->tanggal_jatuh_tempo ?: now()->toDateString())
                    ->untukAset($a->id)->first();

                return match (true) {
                    $bentrok !== null => ['aset' => $a, 'alasan' => 'Dipakai '.$bentrok->nomor.' sampai '.$bentrok->tanggal_jatuh_tempo->translatedFormat('d M'), 'nada' => 'informasi', 'label' => 'Dipinjam'],
                    default => ['aset' => $a, 'alasan' => 'Status '.$a->status->label(), 'nada' => $a->status->nada(), 'label' => $a->status->label()],
                };
            });
    }

    #[Computed]
    public function lamaHari(): ?int
    {
        if (! $this->tanggalSah($this->tanggal_pinjam) || ! $this->tanggalSah($this->tanggal_jatuh_tempo) || $this->tanggal_jatuh_tempo < $this->tanggal_pinjam) {
            return null;
        }

        return (int) Carbon::parse($this->tanggal_pinjam)->diffInDays(Carbon::parse($this->tanggal_jatuh_tempo)) + 1;
    }

    public function render(): View
    {
        return view('livewire.form-peminjaman', [
            'aksi' => $this->peminjamanId
                ? route('transaksi.peminjaman.update', $this->peminjamanId)
                : route('transaksi.peminjaman.store'),
            'pilihanJenis' => JenisPeminjam::pilihan(),
        ]);
    }

    private function tanggalSah(string $tanggal): bool
    {
        try {
            return $tanggal !== '' && Carbon::createFromFormat('Y-m-d', $tanggal) !== false;
        } catch (Throwable) {
            return false;
        }
    }
}
