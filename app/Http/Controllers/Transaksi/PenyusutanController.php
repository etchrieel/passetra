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
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Penyusutan::class);

        $periode = Penyusutan::periodeSah((string) $request->query('periode'))
            ? $request->query('periode')
            : PenyusutanService::periodeBulanLalu();

        $penyusutan = Penyusutan::query()
            ->with(['aset.kategori', 'jurnal'])
            ->periode($periode)
            ->when($request->integer('kategori'), fn ($q, $id) => $q->whereHas('aset', fn ($a) => $a->where('kategori_aset_id', $id)))
            ->when($request->filled('cari'), fn ($q) => $q->whereHas('aset', fn ($a) => $a->cari($request->query('cari'))))
            ->orderBy('aset_id')
            ->paginate($this->perHalaman())
            ->withQueryString();

        return view('transaksi.penyusutan.index', [
            'penyusutan' => $penyusutan,
            'periode' => $periode,
            'totalPeriode' => Penyusutan::query()->periode($periode)->sum('nilai'),
            'periodeTersedia' => Penyusutan::query()->distinct()->orderByDesc('periode')->pluck('periode'),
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
