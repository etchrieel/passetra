<?php

namespace App\Http\Controllers\Master;

use App\Enums\TipeAkun;
use App\Exceptions\AturanBisnisException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\AkunRequest;
use App\Models\Akun;
use App\Models\KategoriAset;
use App\Models\SumberDana;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AkunController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Akun::class);

        $akun = Akun::query()
            ->cari($request->query('cari'))
            ->tipe($request->query('tipe'))
            ->when($request->filled('aktif'), fn ($q) => $q->where('aktif', $request->boolean('aktif')))
            ->orderBy('kode')
            ->paginate($this->perHalaman())
            ->withQueryString();

        return view('master.akun.index', [
            'akun' => $akun,
            'pilihanTipe' => TipeAkun::pilihan(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Akun::class);

        return view('master.akun.form', ['akun' => new Akun(['aktif' => true])]);
    }

    public function store(AkunRequest $request): RedirectResponse
    {
        $akun = Akun::create($request->validated());

        return $this->berhasil('master.akun.index', [], "Akun {$akun->kode} – {$akun->nama} ditambahkan.");
    }

    public function edit(Akun $akun): View
    {
        $this->authorize('update', $akun);

        return view('master.akun.form', ['akun' => $akun]);
    }

    public function update(AkunRequest $request, Akun $akun): RedirectResponse
    {
        $akun->update($request->validated());

        return $this->berhasil('master.akun.index', [], "Akun {$akun->kode} diperbarui.");
    }

    public function destroy(Akun $akun): RedirectResponse
    {
        $this->authorize('delete', $akun);

        $dipakaiKategori = KategoriAset::query()->where(function ($q) use ($akun) {
            foreach (array_keys(KategoriAset::KOLOM_AKUN) as $kolom) {
                $q->orWhere($kolom, $akun->id);
            }
        })->exists();

        if ($akun->sudahDipakai() || $dipakaiKategori || SumberDana::query()->where('akun_bank_id', $akun->id)->exists()) {
            throw new AturanBisnisException(
                "Akun {$akun->kode} sudah dipakai di jurnal, kategori aset, atau sumber dana sehingga tidak dapat dihapus. "
                .'Nonaktifkan akun ini bila tidak dipakai lagi.'
            );
        }

        $akun->delete();

        return $this->berhasil('master.akun.index', [], "Akun {$akun->kode} dihapus.");
    }
}
