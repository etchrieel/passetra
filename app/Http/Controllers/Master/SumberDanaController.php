<?php

namespace App\Http\Controllers\Master;

use App\Exceptions\AturanBisnisException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\SumberDanaRequest;
use App\Models\Akun;
use App\Models\SumberDana;
use App\Services\JournalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SumberDanaController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', SumberDana::class);

        $sumberDana = SumberDana::query()
            ->with('akunBank')
            ->cari($request->query('cari'))
            ->when($request->filled('aktif'), fn ($q) => $q->where('aktif', $request->boolean('aktif')))
            ->when($request->query('akun') === 'belum', fn ($q) => $q->whereNull('akun_bank_id'))
            ->orderBy('kode')
            ->paginate($this->perHalaman())
            ->withQueryString();

        return view('master.sumber-dana.index', ['sumberDana' => $sumberDana]);
    }

    public function create(): View
    {
        $this->authorize('create', SumberDana::class);

        return view('master.sumber-dana.form', [
            'sumberDana' => new SumberDana(['aktif' => true, 'saldo' => 0]),
            'pilihanAkun' => $this->pilihanAkun(),
        ]);
    }

    public function store(SumberDanaRequest $request): RedirectResponse
    {
        $sumberDana = SumberDana::create($request->validated());

        return $this->berhasil('master.sumber-dana.index', [], "Sumber dana {$sumberDana->nama} ditambahkan.");
    }

    public function edit(SumberDana $sumberDana): View
    {
        $this->authorize('update', $sumberDana);

        return view('master.sumber-dana.form', [
            'sumberDana' => $sumberDana,
            'pilihanAkun' => $this->pilihanAkun(),
        ]);
    }

    public function update(SumberDanaRequest $request, SumberDana $sumberDana, JournalService $jurnal): RedirectResponse
    {
        $sumberDana->update($request->validated());

        $pesan = "Sumber dana {$sumberDana->nama} diperbarui.";

        // Akun bank baru diatur → jurnal Draf yang menunggu akun ini diposting otomatis.
        if ($sumberDana->wasChanged('akun_bank_id') && ($diposting = $jurnal->postingDrafYangSiap()) > 0) {
            $pesan .= " {$diposting} jurnal draf kini lengkap dan sudah diposting.";
        }

        return $this->berhasil('master.sumber-dana.index', [], $pesan);
    }

    public function destroy(SumberDana $sumberDana): RedirectResponse
    {
        $this->authorize('delete', $sumberDana);

        if ($sumberDana->pengadaan()->exists() || $sumberDana->perbaikan()->exists() || $sumberDana->aset()->exists()) {
            throw new AturanBisnisException(
                "Sumber dana {$sumberDana->nama} sudah dipakai di pengadaan, perbaikan, atau aset sehingga tidak dapat dihapus. "
                .'Nonaktifkan bila tidak dipakai lagi.'
            );
        }

        $sumberDana->delete();

        return $this->berhasil('master.sumber-dana.index', [], "Sumber dana {$sumberDana->nama} dihapus.");
    }

    private function pilihanAkun()
    {
        return Akun::query()->aktif()->orderBy('kode')->get();
    }
}
