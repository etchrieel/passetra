<?php

namespace App\Http\Controllers\Master;

use App\Exceptions\AturanBisnisException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\KategoriAsetRequest;
use App\Models\Akun;
use App\Models\KategoriAset;
use App\Models\PengadaanDetail;
use App\Services\JournalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KategoriAsetController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', KategoriAset::class);

        $kategori = KategoriAset::query()
            ->withCount('aset')
            ->cari($request->query('cari'))
            ->when($request->filled('aktif'), fn ($q) => $q->where('aktif', $request->boolean('aktif')))
            // Filter "akun belum lengkap" membantu Sarpras menemukan kategori yang akan membuat jurnal gagal/draf.
            ->when($request->query('akun') === 'belum_lengkap', function ($q) {
                $q->where(function ($q) {
                    foreach (array_keys(KategoriAset::KOLOM_AKUN) as $kolom) {
                        $q->orWhereNull($kolom);
                    }
                });
            })
            ->orderBy('kode')
            ->paginate($this->perHalaman())
            ->withQueryString();

        return view('master.kategori-aset.index', ['kategori' => $kategori]);
    }

    public function create(): View
    {
        $this->authorize('create', KategoriAset::class);

        return view('master.kategori-aset.form', [
            'kategori' => new KategoriAset(['aktif' => true, 'disusutkan' => true]),
            'pilihanAkun' => $this->pilihanAkun(),
        ]);
    }

    public function store(KategoriAsetRequest $request): RedirectResponse
    {
        $kategori = KategoriAset::create($request->validated());

        return $this->berhasil('master.kategori-aset.index', [], "Kategori {$kategori->nama} ditambahkan.");
    }

    public function edit(KategoriAset $kategoriAset): View
    {
        $this->authorize('update', $kategoriAset);

        return view('master.kategori-aset.form', [
            'kategori' => $kategoriAset,
            'pilihanAkun' => $this->pilihanAkun(),
        ]);
    }

    public function update(KategoriAsetRequest $request, KategoriAset $kategoriAset, JournalService $jurnal): RedirectResponse
    {
        if ($kategoriAset->aset()->exists() && $request->validated('kode') !== $kategoriAset->kode) {
            throw new AturanBisnisException(
                'Kode kategori tidak dapat diubah karena sudah dipakai di kode aset. Kembalikan kode ke "'.$kategoriAset->kode.'".',
                'kode'
            );
        }

        $kategoriAset->update($request->validated());

        $pesan = "Kategori {$kategoriAset->nama} diperbarui.";

        if ($kategoriAset->wasChanged(array_keys(KategoriAset::KOLOM_AKUN)) && ($diposting = $jurnal->postingDrafYangSiap()) > 0) {
            $pesan .= " {$diposting} jurnal draf kini lengkap dan sudah diposting.";
        }

        return $this->berhasil('master.kategori-aset.index', [], $pesan);
    }

    public function destroy(KategoriAset $kategoriAset): RedirectResponse
    {
        $this->authorize('delete', $kategoriAset);

        if ($kategoriAset->aset()->exists() || PengadaanDetail::query()->where('kategori_aset_id', $kategoriAset->id)->exists()) {
            throw new AturanBisnisException(
                "Kategori {$kategoriAset->nama} sudah dipakai oleh aset atau pengadaan sehingga tidak dapat dihapus. "
                .'Nonaktifkan kategori ini bila tidak dipakai lagi.'
            );
        }

        $kategoriAset->delete();

        return $this->berhasil('master.kategori-aset.index', [], "Kategori {$kategoriAset->nama} dihapus.");
    }

    /** @return array<string, \Illuminate\Support\Collection<int, Akun>> kolom akun → akun aktif yang sesuai jenisnya */
    private function pilihanAkun(): array
    {
        return collect(KategoriAset::JENIS_AKUN)
            ->map(fn ($jenis, string $kolom) => Akun::query()->aktif()->untukKolomKategori($kolom)->orderBy('kode')->get())
            ->all();
    }
}
