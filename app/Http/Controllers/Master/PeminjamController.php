<?php

namespace App\Http\Controllers\Master;

use App\Enums\JenisPeminjam;
use App\Exceptions\AturanBisnisException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\PeminjamRequest;
use App\Models\Peminjam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PeminjamController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Peminjam::class);

        $peminjam = Peminjam::query()
            ->withCount('peminjaman')
            ->cari($request->query('cari'))
            ->jenis($request->query('jenis'))
            ->when($request->filled('kelas'), fn ($q) => $q->where('kelas', $request->query('kelas')))
            ->when($request->filled('aktif'), fn ($q) => $q->where('aktif', $request->boolean('aktif')))
            ->orderBy('nama')
            ->paginate($this->perHalaman())
            ->withQueryString();

        return view('master.peminjam.index', [
            'peminjam' => $peminjam,
            'pilihanJenis' => JenisPeminjam::pilihan(),
            'pilihanKelas' => Peminjam::query()->siswa()->whereNotNull('kelas')->distinct()->orderBy('kelas')->pluck('kelas'),
        ]);
    }

    public function show(Peminjam $peminjam): View
    {
        $this->authorize('view', $peminjam);

        return view('master.peminjam.show', [
            'peminjam' => $peminjam,
            'riwayat' => $peminjam->peminjaman()->with('aset')->latest('tanggal_pinjam')->paginate($this->perHalaman()),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Peminjam::class);

        return view('master.peminjam.form', [
            'peminjam' => new Peminjam(['aktif' => true, 'jenis' => JenisPeminjam::Siswa]),
            'pilihanJenis' => JenisPeminjam::pilihan(),
        ]);
    }

    public function store(PeminjamRequest $request): RedirectResponse
    {
        $peminjam = Peminjam::create($request->validated());

        return $this->berhasil('master.peminjam.index', [], "Peminjam {$peminjam->nama} ({$peminjam->jenis->label()}) ditambahkan.");
    }

    public function edit(Peminjam $peminjam): View
    {
        $this->authorize('update', $peminjam);

        return view('master.peminjam.form', [
            'peminjam' => $peminjam,
            'pilihanJenis' => JenisPeminjam::pilihan(),
        ]);
    }

    public function update(PeminjamRequest $request, Peminjam $peminjam): RedirectResponse
    {
        if ($peminjam->peminjaman()->exists() && $request->validated('jenis') !== $peminjam->jenis->value) {
            throw new AturanBisnisException(
                'Jenis peminjam tidak dapat diubah karena sudah memiliki riwayat peminjaman. Tambahkan sebagai peminjam baru bila jenisnya berubah.',
                'jenis'
            );
        }

        $peminjam->update($request->validated());

        return $this->berhasil('master.peminjam.index', [], "Peminjam {$peminjam->nama} diperbarui.");
    }

    public function destroy(Peminjam $peminjam): RedirectResponse
    {
        $this->authorize('delete', $peminjam);

        if ($peminjam->peminjaman()->exists() || $peminjam->peminjamanSebagaiPenanggungJawab()->exists()) {
            throw new AturanBisnisException(
                "Peminjam {$peminjam->nama} sudah memiliki riwayat peminjaman sehingga tidak dapat dihapus. "
                .'Nonaktifkan peminjam ini (mis. siswa yang sudah lulus).'
            );
        }

        $peminjam->delete();

        return $this->berhasil('master.peminjam.index', [], "Peminjam {$peminjam->nama} dihapus.");
    }
}
