<?php

namespace App\Http\Controllers;

use App\Enums\JenisJurnal;
use App\Enums\StatusJurnal;
use App\Models\Jurnal;
use App\Services\JournalService;
use App\Support\FilterPeriode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Daftar jurnal (hanya baca) + tindakan atas jurnal Draf.
 * Laporan Jurnal umum resmi ada di menu Laporan (Tahap 4).
 */
class JurnalController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Jurnal::class);
        $periode = FilterPeriode::dariRequest($request);

        $jurnal = Jurnal::query()
            ->with('detail.akun')
            ->cari($request->query('cari'))
            ->jenis($request->query('jenis'))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->periode($periode->dari, $periode->sampai)
            ->latest('tanggal')
            ->latest('id')
            ->paginate($this->perHalaman())
            ->withQueryString();

        return view('jurnal.index', [
            'jurnal' => $jurnal,
            'periode' => $periode,
            'pilihanJenis' => JenisJurnal::pilihan(),
            'pilihanStatus' => StatusJurnal::pilihan(),
            'jumlahDraf' => Jurnal::query()->draf()->count(),
        ]);
    }

    public function show(Jurnal $jurnal): View
    {
        $this->authorize('view', $jurnal);
        $jurnal->load(['detail.akun', 'sumber', 'dibuatOleh']);

        return view('jurnal.show', ['jurnal' => $jurnal]);
    }

    public function perbaruiDraf(Jurnal $jurnal, JournalService $service): RedirectResponse
    {
        $this->authorize('perbaruiDraf', $jurnal);

        if ($service->perbaruiDraf($jurnal)) {
            return $this->berhasil('jurnal.show', $jurnal, "Jurnal {$jurnal->nomor} lengkap dan sudah diposting.");
        }

        $jurnal->refresh()->load('detail');

        return redirect()->route('jurnal.show', $jurnal)->with(
            'peringatan',
            "Jurnal {$jurnal->nomor} masih Draf karena ".implode('; ', $jurnal->akunBelumDiatur()).' belum diatur. Atur akunnya di Master data.'
        );
    }

    public function postingSemuaDraf(JournalService $service): RedirectResponse
    {
        $this->authorize('perbaruiDraf', Jurnal::class);

        $jumlah = $service->postingDrafYangSiap();
        $sisa = Jurnal::query()->draf()->count();

        return redirect()->route('jurnal.index', ['status' => StatusJurnal::Draf->value])->with(
            $sisa > 0 ? 'peringatan' : 'berhasil',
            "{$jumlah} jurnal draf diposting. ".($sisa > 0 ? "{$sisa} jurnal masih Draf karena akunnya belum diatur." : 'Tidak ada jurnal draf tersisa.')
        );
    }
}
