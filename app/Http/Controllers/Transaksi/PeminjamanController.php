<?php

namespace App\Http\Controllers\Transaksi;

use App\Enums\JenisPeminjam;
use App\Enums\StatusPeminjaman;
use App\Http\Controllers\Controller;
use App\Http\Requests\Transaksi\AlasanPenolakanRequest;
use App\Http\Requests\Transaksi\KembalikanPeminjamanRequest;
use App\Http\Requests\Transaksi\PeminjamanRequest;
use App\Models\Peminjam;
use App\Models\Peminjaman;
use App\Services\PeminjamanService;
use App\Support\FilterPeriode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PeminjamanController extends Controller
{
    public function __construct(private readonly PeminjamanService $service) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Peminjaman::class);
        $periode = FilterPeriode::dariRequest($request);

        $peminjaman = Peminjaman::query()
            ->with(['peminjam', 'penanggungJawab'])
            ->withCount('detail')
            ->cariLengkap($request->query('cari'))
            ->status($request->query('status'))
            ->jenisPeminjam($request->query('jenis_peminjam'))
            ->periode($periode->dari, $periode->sampai)
            ->latest('tanggal_pinjam')
            ->latest('id')
            ->paginate($this->perHalaman())
            ->withQueryString();

        return view('transaksi.peminjaman.index', [
            'peminjaman' => $peminjaman,
            'periode' => $periode,
            // "Terlambat" ditampilkan sebagai pilihan filter walau bukan status tersimpan.
            // Tahap "Disetujui" sudah tidak dipakai di alur peminjaman.
            'pilihanStatus' => \Illuminate\Support\Arr::except(StatusPeminjaman::pilihan(), [StatusPeminjaman::Disetujui->value]) + ['terlambat' => 'Terlambat'],
            'pilihanJenisPeminjam' => JenisPeminjam::pilihan(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Peminjaman::class);

        return view('transaksi.peminjaman.form', array_merge([
            'peminjaman' => new Peminjaman([
                'tanggal_pengajuan' => now(),
                'tanggal_pinjam' => now(),
                'tanggal_jatuh_tempo' => now(),
            ]),
        ], $this->pilihan()));
    }

    public function store(PeminjamanRequest $request): RedirectResponse
    {
        $peminjaman = $this->service->buat($request->validated(), $request->validated('aset_ids'), $request->user());

        return $this->berhasil('transaksi.peminjaman.show', $peminjaman, "Peminjaman {$peminjaman->nomor} dicatat dengan status Diajukan.");
    }

    public function show(Peminjaman $peminjaman): View
    {
        $this->authorize('view', $peminjaman);

        $peminjaman->load([
            'peminjam', 'penanggungJawab', 'detail.aset.kategori',
            'dibuatOleh', 'disetujuiOleh', 'ditolakOleh', 'diserahkanOleh', 'diterimaKembaliOleh',
        ]);

        return view('transaksi.peminjaman.show', ['peminjaman' => $peminjaman]);
    }

    public function edit(Peminjaman $peminjaman): View
    {
        $this->authorize('update', $peminjaman);
        $peminjaman->load('detail.aset');

        return view('transaksi.peminjaman.form', array_merge(['peminjaman' => $peminjaman], $this->pilihan()));
    }

    public function update(PeminjamanRequest $request, Peminjaman $peminjaman): RedirectResponse
    {
        $peminjaman = $this->service->perbarui($peminjaman, $request->validated(), $request->validated('aset_ids'));

        return $this->berhasil('transaksi.peminjaman.show', $peminjaman, "Peminjaman {$peminjaman->nomor} diperbarui.");
    }

    public function destroy(Peminjaman $peminjaman): RedirectResponse
    {
        $this->authorize('delete', $peminjaman);
        $this->service->hapus($peminjaman);

        return $this->berhasil('transaksi.peminjaman.index', [], "Peminjaman {$peminjaman->nomor} dihapus.");
    }

    public function tolak(AlasanPenolakanRequest $request, Peminjaman $peminjaman): RedirectResponse
    {
        $this->service->tolak($peminjaman, $request->validated('alasan'), $request->user());

        return $this->berhasil('transaksi.peminjaman.show', $peminjaman, "Peminjaman {$peminjaman->nomor} ditolak.");
    }

    public function serahkan(Request $request, Peminjaman $peminjaman): RedirectResponse
    {
        $this->authorize('serahkan', $peminjaman);
        $this->service->serahkan($peminjaman, $request->user());

        return $this->berhasil('transaksi.peminjaman.show', $peminjaman, "Aset pada peminjaman {$peminjaman->nomor} sudah diserahkan ke peminjam.");
    }

    public function kembalikan(KembalikanPeminjamanRequest $request, Peminjaman $peminjaman): RedirectResponse
    {
        $this->service->kembalikan(
            $peminjaman,
            (array) $request->validated('kondisi', []),
            $request->validated('catatan_pengembalian'),
            $request->user(),
        );

        return $this->berhasil('transaksi.peminjaman.show', $peminjaman, "Peminjaman {$peminjaman->nomor} ditandai sudah dikembalikan.");
    }

    /** @return array<string, mixed> */
    private function pilihan(): array
    {
        return [
            'pilihanJenisPeminjam' => JenisPeminjam::pilihan(),
            'pilihanGuru' => Peminjam::query()->guru()->aktif()->orderBy('nama')->get(),
            'lamaPinjamMaksimal' => config('passetra.peminjaman.lama_pinjam_maksimal_hari'),
        ];
    }
}
