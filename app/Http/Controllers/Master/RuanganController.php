<?php

namespace App\Http\Controllers\Master;

use App\Exceptions\AturanBisnisException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\RuanganRequest;
use App\Models\PengadaanDetail;
use App\Models\Ruangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RuanganController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Ruangan::class);

        $ruangan = Ruangan::query()
            ->withCount('aset')
            ->cari($request->query('cari'))
            ->when($request->filled('gedung'), fn ($q) => $q->where('gedung', $request->query('gedung')))
            ->when($request->filled('aktif'), fn ($q) => $q->where('aktif', $request->boolean('aktif')))
            ->orderBy('kode')
            ->paginate($this->perHalaman())
            ->withQueryString();

        return view('master.ruangan.index', [
            'ruangan' => $ruangan,
            'pilihanGedung' => Ruangan::query()->whereNotNull('gedung')->distinct()->orderBy('gedung')->pluck('gedung'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Ruangan::class);

        return view('master.ruangan.form', ['ruangan' => new Ruangan(['aktif' => true])]);
    }

    public function store(RuanganRequest $request): RedirectResponse
    {
        $ruangan = Ruangan::create($request->validated());

        return $this->berhasil('master.ruangan.index', [], "Ruangan {$ruangan->nama} ditambahkan.");
    }

    public function edit(Ruangan $ruangan): View
    {
        $this->authorize('update', $ruangan);

        return view('master.ruangan.form', ['ruangan' => $ruangan]);
    }

    public function update(RuanganRequest $request, Ruangan $ruangan): RedirectResponse
    {
        $ruangan->update($request->validated());

        return $this->berhasil('master.ruangan.index', [], "Ruangan {$ruangan->nama} diperbarui.");
    }

    public function destroy(Ruangan $ruangan): RedirectResponse
    {
        $this->authorize('delete', $ruangan);

        if ($ruangan->aset()->exists() || PengadaanDetail::query()->where('ruangan_id', $ruangan->id)->exists()) {
            throw new AturanBisnisException(
                "Ruangan {$ruangan->nama} masih dipakai oleh aset atau pengadaan sehingga tidak dapat dihapus. "
                .'Pindahkan asetnya ke ruangan lain, atau nonaktifkan ruangan ini.'
            );
        }

        $ruangan->delete();

        return $this->berhasil('master.ruangan.index', [], "Ruangan {$ruangan->nama} dihapus.");
    }
}
