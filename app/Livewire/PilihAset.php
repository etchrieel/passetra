<?php

namespace App\Livewire;

use App\Livewire\Concerns\AmbilGalatSesi;
use App\Models\Aset;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Pemilih aset dengan pencarian (dipakai di formulir perbaikan & usulan
 * penghapusan). Mengirim nilai lewat input tersembunyi bernama $nama.
 */
class PilihAset extends Component
{
    use AmbilGalatSesi;

    #[Locked]
    public string $nama = 'aset_id';

    #[Locked]
    public string $label = 'Aset';

    /** @var array<int, string> status aset yang boleh dipilih */
    #[Locked]
    public array $status = [];

    public string $nilai = '';

    public string $cari = '';

    public function mount(string $nama = 'aset_id', string $label = 'Aset', array $status = [], mixed $awal = null): void
    {
        $this->nama = $nama;
        $this->label = $label;
        $this->status = $status;
        $this->nilai = (string) old($nama, $awal ?? '');
        $this->ambilGalatSesi();
    }

    public function pilih(int $id): void
    {
        $this->nilai = (string) $id;
        $this->cari = '';
        unset($this->terpilih);
        $this->resetErrorBag($this->nama);
    }

    public function ganti(): void
    {
        $this->nilai = '';
        unset($this->terpilih);
    }

    #[Computed]
    public function terpilih(): ?Aset
    {
        return $this->nilai !== '' ? Aset::query()->with(['kategori', 'ruangan'])->find((int) $this->nilai) : null;
    }

    #[Computed]
    public function hasil()
    {
        if (mb_strlen(trim($this->cari)) < 2) {
            return collect();
        }

        return Aset::query()
            ->with('kategori')
            ->when($this->status !== [], fn ($q) => $q->whereIn('status', $this->status))
            ->cari($this->cari)
            ->orderBy('kode')
            ->limit(8)
            ->get();
    }

    public function render(): View
    {
        return view('livewire.pilih-aset');
    }
}
