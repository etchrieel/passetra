<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\User;
use App\Support\FilterPeriode;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Jejak audit (hanya baca). DITETAPKAN SEKOLAH: hanya Kepala Sekolah,
 * sebagai pengendali risiko pemisahan tugas Sarpras.
 */
class LogAktivitasController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', LogAktivitas::class);
        $periode = FilterPeriode::dariRequest($request);

        $log = LogAktivitas::query()
            ->with('user')
            ->aksi($request->query('aksi'))
            ->periode($periode->dari, $periode->sampai)
            ->when($request->integer('pengguna'), fn ($q, $id) => $q->where('user_id', $id))
            ->when($request->filled('cari'), fn ($q) => $q->where('deskripsi', 'like', '%'.$request->query('cari').'%'))
            ->latest('created_at')
            ->latest('id')
            ->paginate($this->perHalaman())
            ->withQueryString();

        return view('log-aktivitas.index', [
            'log' => $log,
            'periode' => $periode,
            'pilihanAksi' => LogAktivitas::query()->distinct()->orderBy('aksi')->pluck('aksi'),
            'pilihanPengguna' => User::query()->orderBy('name')->get(),
        ]);
    }
}
