<?php

namespace App\Http\Controllers\Transaksi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transaksi\JalankanPenyusutanRequest;
use App\Models\KategoriAset;
use App\Models\Penyusutan;
use App\Services\PenyusutanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenyusutanController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $this->authorize('viewAny', Penyusutan::class);

        // Periode selalu tahun; tautan lama berformat YYYY-MM diarahkan ke tahunnya.
        $diminta = substr((string) $request->query('periode'), 0, 4);
        $periode = Penyusutan::periodeSah($diminta) ? $diminta : PenyusutanService::tahunTerakhirBolehDiproses();
        if ($request->filled('periode') && $request->query('periode') !== $periode) {
            return redirect()->route('transaksi.penyusutan.index', array_merge($request->query(), ['periode' => $periode]));
        }

        // Satu baris per aset per tahun (baris bulanan lama tahun itu ikut dijumlahkan).
        $penyusutan = Penyusutan::query()
            ->selectRaw('MAX(id) as id, aset_id, SUM(nilai) as nilai, MAX(akumulasi_sesudah) as akumulasi_sesudah, MIN(nilai_buku_sesudah) as nilai_buku_sesudah, COUNT(*) as jumlah_baris')
            ->with(['aset.kategori', 'jurnal'])
            ->tahun($periode)
            ->groupBy('aset_id')
            ->when($request->integer('kategori'), fn ($q, $id) => $q->whereHas('aset', fn ($a) => $a->where('kategori_aset_id', $id)))
            ->when($request->filled('cari'), fn ($q) => $q->whereHas('aset', fn ($a) => $a->cari($request->query('cari'))))
            ->orderBy('aset_id')
            ->paginate($this->perHalaman())
            ->withQueryString();

        return view('transaksi.penyusutan.index', [
            'penyusutan' => $penyusutan,
            'periode' => $periode,
            'totalPeriode' => Penyusutan::query()->tahun($periode)->sum('nilai'),
            'periodeTersedia' => Penyusutan::query()->pluck('periode')->map(fn ($p) => substr($p, 0, 4))->unique()->sortDesc()->values(),
            'pilihanKategori' => KategoriAset::query()->orderBy('nama')->get(),
        ]);
    }

    public function jalankan(JalankanPenyusutanRequest $request, PenyusutanService $service): RedirectResponse
    {
        $hasil = $service->jalankan($request->validated('periode'), $request->user());

        return redirect()
            ->route('transaksi.penyusutan.index', ['periode' => $hasil->periode])
            ->with('berhasil', $hasil->ringkasan())
            ->with('penyusutan_dilewati', $hasil->dilewati);
    }
}
