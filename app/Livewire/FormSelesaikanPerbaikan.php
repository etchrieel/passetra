<?php

namespace App\Livewire;

use App\Enums\KondisiAset;
use App\Livewire\Concerns\AmbilGalatSesi;
use App\Models\Perbaikan;
use App\Models\SumberDana;
use App\Services\JournalService;
use App\Services\Jurnal\BarisJurnal;
use App\Support\Uang;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Formulir menutup perbaikan dengan PRATINJAU JURNAL OTOMATIS. Pratinjau
 * memakai penyusun baris yang sama dengan JournalService sehingga yang
 * tampil = yang akan dijurnal. Bila akun belum diatur, ditampilkan bahwa
 * jurnal akan disimpan sebagai Draf.
 */
class FormSelesaikanPerbaikan extends Component
{
    use AmbilGalatSesi;

    #[Locked]
    public int $perbaikanId;

    public string $hasil_akhir = 'selesai';

    public string $tanggal_selesai = '';

    public string $biaya = '0';

    public string $sumber_dana_id = '';

    public string $hasil = '';

    public string $kondisi_setelah = 'baik';

    public function mount(Perbaikan $perbaikan): void
    {
        $this->perbaikanId = $perbaikan->id;
        $this->hasil_akhir = (string) old('hasil_akhir', 'selesai');
        $this->tanggal_selesai = (string) old('tanggal_selesai', now()->toDateString());
        $this->biaya = (string) old('biaya', '0');
        $this->sumber_dana_id = (string) old('sumber_dana_id', '');
        $this->hasil = (string) old('hasil', '');
        $this->kondisi_setelah = (string) old('kondisi_setelah', KondisiAset::Baik->value);

        $this->ambilGalatSesi();
    }

    #[Computed]
    public function pilihanSumberDana()
    {
        return SumberDana::query()->aktif()->orderBy('nama')->get();
    }

    /**
     * @return array{baris: array<int, array<string, mixed>>, draf: bool, kurang: array<int, string>}|null
     */
    #[Computed]
    public function pratinjau(): ?array
    {
        if (! is_numeric($this->biaya) || Uang::keSen($this->biaya) <= 0) {
            return null;
        }

        /** @var Perbaikan $perbaikan */
        $perbaikan = Perbaikan::query()->with('aset.kategori')->findOrFail($this->perbaikanId);
        $perbaikan->biaya = Uang::dariSen(Uang::keSen($this->biaya));
        $perbaikan->sumber_dana_id = $this->sumber_dana_id !== '' ? (int) $this->sumber_dana_id : null;
        $perbaikan->setRelation('sumberDana', $perbaikan->sumber_dana_id ? SumberDana::query()->find($perbaikan->sumber_dana_id) : null);

        $baris = app(JournalService::class)->barisPerbaikan($perbaikan);
        $akun = \App\Models\Akun::query()->whereIn('id', array_filter(array_map(fn (BarisJurnal $b) => $b->akunId, $baris)))->get()->keyBy('id');

        $hasil = array_map(fn (BarisJurnal $b) => [
            'akun' => $b->akunId ? $akun->get($b->akunId)?->label : null,
            'dibutuhkan' => $b->akunDibutuhkan,
            'keterangan' => $b->keterangan,
            'debit' => $b->debitSen / 100,
            'kredit' => $b->kreditSen / 100,
        ], $baris);

        $kurang = array_values(array_unique(array_map(
            fn (BarisJurnal $b) => $b->akunDibutuhkan,
            array_filter($baris, fn (BarisJurnal $b) => ! $b->akunLengkap())
        )));

        return ['baris' => $hasil, 'draf' => $kurang !== [], 'kurang' => $kurang];
    }

    public string $akunBebanDipilih = '';

    #[Computed]
    public function perbaikan(): Perbaikan
    {
        return Perbaikan::query()->with(['aset.kategori', 'aset.ruangan'])->findOrFail($this->perbaikanId);
    }

    /** Akun beban yang dapat dipilih untuk melengkapi kategori (prototipe S14). */
    #[Computed]
    public function pilihanAkunBeban()
    {
        return \App\Models\Akun::query()->aktif()->tipe(\App\Enums\TipeAkun::Beban)->orderBy('kode')->get();
    }

    public function bolehAturKategori(): bool
    {
        return auth()->user()?->can('update', $this->perbaikan->aset->kategori) ?? false;
    }

    /**
     * "Pakai akun ini": melengkapi akun beban pemeliharaan pada kategori aset
     * langsung dari layar perbaikan. Perubahan tercatat di log aktivitas.
     */
    public function aturAkunBeban(): void
    {
        $kategori = $this->perbaikan->aset->kategori;
        abort_unless($this->bolehAturKategori(), 403);

        $akun = $this->pilihanAkunBeban->firstWhere('id', (int) $this->akunBebanDipilih);
        if (! $akun) {
            $this->addError('akunBebanDipilih', 'Pilih akun beban dari daftar terlebih dahulu, lalu klik Pakai akun ini.');

            return;
        }

        $kategori->update(['akun_beban_pemeliharaan_id' => $akun->id]);
        unset($this->perbaikan, $this->pratinjau);
        $this->akunBebanDipilih = '';
        session()->flash('berhasil', "Akun {$akun->label} dipasang sebagai akun beban pemeliharaan kategori {$kategori->nama}.");
    }

    public function render(): View
    {
        return view('livewire.form-selesaikan-perbaikan', [
            'aksi' => route('transaksi.perbaikan.selesaikan', $this->perbaikanId),
            'pilihanKondisi' => KondisiAset::pilihan(),
        ]);
    }
}
