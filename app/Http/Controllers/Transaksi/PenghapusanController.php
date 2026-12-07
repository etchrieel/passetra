<?php

namespace App\Http\Controllers\Transaksi;

use App\Enums\HasilRekomendasi;
use App\Enums\StatusAset;
use App\Enums\StatusPenghapusan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Transaksi\AlasanPenolakanRequest;
use App\Http\Requests\Transaksi\PenghapusanRequest;
use App\Http\Requests\Transaksi\SetujuiPenghapusanRequest;
use App\Models\Aset;
use App\Models\Penghapusan;
use App\Services\PenghapusanService;
use App\Services\PenilaiPenghapusanService;
use App\Support\FilterPeriode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Penghapusan aset dibantu penilai berbobot ("AI"). Skor hanya saran;
 * keputusan Disetujui/Ditolak ada di Kepala Sekolah.
 */
class PenghapusanController extends Controller
{
    public function __construct(
        private readonly PenghapusanService $service,
        private readonly PenilaiPenghapusanService $penilai,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Penghapusan::class);
        $periode = FilterPeriode::dariRequest($request);

        $penghapusan = Penghapusan::query()
            ->with(['aset.kategori', 'rekomendasi'])
            ->cari($request->query('cari'))
            ->status($request->query('status'))
            ->periode($periode->dari, $periode->sampai)
            ->latest('tanggal_usul')
            ->latest('id')
            ->paginate($this->perHalaman())
            ->withQueryString();

        return view('transaksi.penghapusan.index', [
            'penghapusan' => $penghapusan,
            'periode' => $periode,
            'pilihanStatus' => StatusPenghapusan::pilihan(),
        ]);
    }

    /** Daftar aset beserta skor rekomendasi terakhir (kandidat penghapusan). */
    public function rekomendasi(Request $request): View
    {
        $this->authorize('viewAny', Penghapusan::class);

        $aset = Aset::query()
            ->with(['kategori', 'rekomendasiTerakhir'])
            ->whereIn('status', [StatusAset::Tersedia->value, StatusAset::RusakBerat->value])
            ->cari($request->query('cari'))
            ->diKategori($request->integer('kategori') ?: null)
            ->when($request->filled('hasil'), fn ($q) => $q->whereHas(
                'rekomendasiTerakhir',
                fn ($r) => $r->where('hasil', $request->query('hasil'))
            ))
            // Kandidat paling layak dihapus tampil paling atas (prototipe S8).
            ->orderByDesc(\App\Models\RekomendasiPenghapusan::query()->select('skor')
                ->whereColumn('rekomendasi_penghapusan.aset_id', 'aset.id')->latest('id')->limit(1))
            ->orderBy('kode')
            ->paginate($this->perHalaman())
            ->withQueryString();

        $dasar = fn () => Aset::query()->whereIn('status', [StatusAset::Tersedia->value, StatusAset::RusakBerat->value]);
        $perHasil = collect(HasilRekomendasi::cases())->mapWithKeys(fn (HasilRekomendasi $h) => [
            $h->value => $dasar()->whereHas('rekomendasiTerakhir', fn ($r) => $r->where('hasil', $h->value))->count(),
        ]);

        return view('transaksi.penghapusan.rekomendasi', [
            'aset' => $aset,
            'pilihanHasil' => HasilRekomendasi::pilihan(),
            'perHasil' => $perHasil,
            'jumlahDinilai' => $dasar()->whereHas('rekomendasiTerakhir')->count(),
            'jumlahKandidat' => $dasar()->count(),
            'terakhirDihitung' => \App\Models\RekomendasiPenghapusan::query()->max('created_at'),
            'diusulkan' => Penghapusan::query()->menungguPersetujuan()->pluck('aset_id')->all(),
            'bobot' => config('passetra.penilaian_penghapusan.bobot'),
            'ambang' => config('passetra.penilaian_penghapusan.ambang'),
        ]);
    }

    /** Hitung skor satu aset (POST aset_id) atau semua aset di halaman rekomendasi. */
    public function hitungSkor(Request $request): RedirectResponse
    {
        $this->authorize('hitungSkor', Penghapusan::class);

        $request->validate(
            ['aset_id' => ['nullable', 'integer', 'exists:aset,id']],
            ['aset_id.exists' => 'Aset tidak ditemukan. Muat ulang halaman lalu coba lagi.']
        );

        if ($request->filled('aset_id')) {
            $aset = Aset::query()->findOrFail($request->integer('aset_id'));
            $rekomendasi = $this->penilai->nilai($aset, $request->user());

            return back()->with('berhasil', "Skor {$aset->kode}: {$rekomendasi->alasan}");
        }

        $jumlah = 0;
        Aset::query()
            ->whereIn('status', [StatusAset::Tersedia->value, StatusAset::RusakBerat->value])
            ->orderBy('id')
            ->each(function (Aset $aset) use ($request, &$jumlah) {
                $this->penilai->nilai($aset, $request->user());
                $jumlah++;
            });

        return back()->with('berhasil', "Skor rekomendasi dihitung ulang untuk {$jumlah} aset.");
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Penghapusan::class);

        $aset = $request->filled('aset') ? Aset::query()->with('rekomendasiTerakhir')->findOrFail($request->integer('aset')) : null;

        return view('transaksi.penghapusan.form', [
            'penghapusan' => new Penghapusan([
                'aset_id' => $aset?->id,
                'tanggal_usul' => now(),
                'rekomendasi_penghapusan_id' => $aset?->rekomendasiTerakhir?->id,
            ]),
            'aset' => $aset,
        ]);
    }

    public function store(PenghapusanRequest $request): RedirectResponse
    {
        $penghapusan = $this->service->usulkan($request->validated(), $request->user());

        return $this->berhasil('transaksi.penghapusan.show', $penghapusan, "Usulan penghapusan {$penghapusan->nomor} dikirim ke Kepala Sekolah.");
    }

    public function show(Penghapusan $penghapusan): View
    {
        $this->authorize('view', $penghapusan);

        $penghapusan->load(['aset.kategori', 'aset.rekomendasiTerakhir', 'rekomendasi', 'jurnal.detail.akun', 'diusulkanOleh', 'disetujuiOleh', 'ditolakOleh']);

        return view('transaksi.penghapusan.show', ['penghapusan' => $penghapusan]);
    }

    public function edit(Penghapusan $penghapusan): View
    {
        $this->authorize('update', $penghapusan);
        $penghapusan->load('aset.rekomendasiTerakhir');

        return view('transaksi.penghapusan.form', ['penghapusan' => $penghapusan, 'aset' => $penghapusan->aset]);
    }

    public function update(PenghapusanRequest $request, Penghapusan $penghapusan): RedirectResponse
    {
        $penghapusan = $this->service->perbarui($penghapusan, $request->validated());

        return $this->berhasil('transaksi.penghapusan.show', $penghapusan, "Usulan {$penghapusan->nomor} diperbarui.");
    }

    public function destroy(Penghapusan $penghapusan): RedirectResponse
    {
        $this->authorize('delete', $penghapusan);
        $this->service->hapus($penghapusan);

        return $this->berhasil('transaksi.penghapusan.index', [], "Usulan {$penghapusan->nomor} dibatalkan.");
    }

    public function setujui(SetujuiPenghapusanRequest $request, Penghapusan $penghapusan): RedirectResponse
    {
        $jurnal = $this->service->setujui(
            $penghapusan,
            $request->validated('tanggal_penghapusan'),
            $request->validated('catatan_keputusan'),
            $request->user(),
        );

        return $this->berhasil('transaksi.penghapusan.show', $penghapusan, "Penghapusan {$penghapusan->nomor} disetujui. Jurnal {$jurnal->nomor} dibentuk otomatis.");
    }

    public function tolak(AlasanPenolakanRequest $request, Penghapusan $penghapusan): RedirectResponse
    {
        $this->service->tolak($penghapusan, $request->validated('alasan'), $request->user());

        return $this->berhasil('transaksi.penghapusan.show', $penghapusan, "Usulan penghapusan {$penghapusan->nomor} ditolak.");
    }
}
