<?php

namespace App\Http\Controllers\Transaksi;

use App\Enums\StatusPengadaan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Transaksi\AlasanPenolakanRequest;
use App\Http\Requests\Transaksi\BayarPengadaanRequest;
use App\Http\Requests\Transaksi\PengadaanRequest;
use App\Http\Requests\Transaksi\TerimaBarangRequest;
use App\Models\KategoriAset;
use App\Models\Pengadaan;
use App\Models\Ruangan;
use App\Models\SumberDana;
use App\Services\PengadaanService;
use App\Support\FilterPeriode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller tipis: validasi di Form Request, hak akses di Policy, aturan
 * bisnis & perubahan status di PengadaanService.
 */
class PengadaanController extends Controller
{
    public function __construct(private readonly PengadaanService $service) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Pengadaan::class);
        $periode = FilterPeriode::dariRequest($request);

        $pengadaan = Pengadaan::query()
            ->with('sumberDana')
            ->withCount('detail')
            ->cari($request->query('cari'))
            ->status($request->query('status'))
            ->periode($periode->dari, $periode->sampai)
            ->when($request->integer('sumber_dana'), fn ($q, $id) => $q->where('sumber_dana_id', $id))
            ->latest('tanggal')
            ->latest('id')
            ->paginate($this->perHalaman())
            ->withQueryString();

        return view('transaksi.pengadaan.index', [
            'pengadaan' => $pengadaan,
            'periode' => $periode,
            'pilihanStatus' => StatusPengadaan::pilihan(),
            'pilihanSumberDana' => SumberDana::query()->orderBy('nama')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Pengadaan::class);

        return view('transaksi.pengadaan.form', array_merge(
            ['pengadaan' => new Pengadaan(['tanggal' => now()])],
            $this->pilihan()
        ));
    }

    public function store(PengadaanRequest $request): RedirectResponse
    {
        $pengadaan = $this->service->buat($request->dataHeader(), $request->dataBaris(), $request->user());

        return $this->setelahSimpan($request, $pengadaan, "Pengadaan {$pengadaan->nomor} disimpan sebagai Draf.");
    }

    /**
     * Tombol "Ajukan" pada formulir (prototipe S1): simpan draf lalu langsung ajukan.
     * Bila pengajuan ditolak aturan (mis. saldo kurang), draf tetap tersimpan dan
     * pengguna diarahkan ke formulir ubah dengan pesan di bawah isian terkait.
     */
    private function setelahSimpan(PengadaanRequest $request, Pengadaan $pengadaan, string $pesanDraf): RedirectResponse
    {
        if ($request->input('aksi') !== 'ajukan' || ! $request->user()->can('ajukan', $pengadaan)) {
            return $this->berhasil('transaksi.pengadaan.show', $pengadaan, $pesanDraf);
        }

        try {
            $this->service->ajukan($pengadaan);
        } catch (\App\Exceptions\AturanBisnisException $e) {
            return redirect()->route('transaksi.pengadaan.edit', $pengadaan)
                ->with('peringatan', "Draf {$pengadaan->nomor} sudah tersimpan, tetapi belum dapat diajukan.")
                ->withErrors([$e->isian ?? 'umum' => $e->getMessage()]);
        }

        return $this->berhasil('transaksi.pengadaan.show', $pengadaan, "Pengadaan {$pengadaan->nomor} diajukan ke Kepala Sekolah.");
    }

    public function show(Pengadaan $pengadaan): View
    {
        $this->authorize('view', $pengadaan);

        $pengadaan->load([
            'sumberDana', 'detail.kategori', 'detail.ruangan', 'detail.aset',
            'jurnal.detail.akun', 'dibuatOleh', 'disetujuiOleh', 'ditolakOleh', 'diterimaOleh', 'dibayarOleh',
        ]);

        return view('transaksi.pengadaan.show', ['pengadaan' => $pengadaan]);
    }

    public function edit(Pengadaan $pengadaan): View
    {
        $this->authorize('update', $pengadaan);
        $pengadaan->load('detail');

        return view('transaksi.pengadaan.form', array_merge(['pengadaan' => $pengadaan], $this->pilihan()));
    }

    public function update(PengadaanRequest $request, Pengadaan $pengadaan): RedirectResponse
    {
        $pengadaan = $this->service->perbarui($pengadaan, $request->dataHeader(), $request->dataBaris());

        return $this->setelahSimpan($request, $pengadaan, "Pengadaan {$pengadaan->nomor} diperbarui.");
    }

    public function destroy(Pengadaan $pengadaan): RedirectResponse
    {
        $this->authorize('delete', $pengadaan);
        $label = $pengadaan->status === StatusPengadaan::Draf ? 'Draf pengadaan' : 'Pengajuan pengadaan';
        $this->service->hapus($pengadaan);

        return $this->berhasil('transaksi.pengadaan.index', [], "{$label} {$pengadaan->nomor} dihapus.");
    }

    public function ajukan(Pengadaan $pengadaan): RedirectResponse
    {
        $this->authorize('ajukan', $pengadaan);
        $this->service->ajukan($pengadaan);

        return $this->berhasil('transaksi.pengadaan.show', $pengadaan, "Pengadaan {$pengadaan->nomor} diajukan ke Kepala Sekolah.");
    }

    public function setujui(Request $request, Pengadaan $pengadaan): RedirectResponse
    {
        $this->authorize('setujui', $pengadaan);
        $this->service->setujui($pengadaan, $request->user());

        return $this->berhasil('transaksi.pengadaan.show', $pengadaan, "Pengadaan {$pengadaan->nomor} disetujui.");
    }

    public function tolak(AlasanPenolakanRequest $request, Pengadaan $pengadaan): RedirectResponse
    {
        $this->service->tolak($pengadaan, $request->validated('alasan'), $request->user());

        return $this->berhasil('transaksi.pengadaan.show', $pengadaan, "Pengadaan {$pengadaan->nomor} ditolak.");
    }

    public function terimaBarang(TerimaBarangRequest $request, Pengadaan $pengadaan): RedirectResponse
    {
        $aset = $this->service->terimaBarang($pengadaan, $request->validated('tanggal_diterima'), $request->user());

        return $this->berhasil(
            'transaksi.pengadaan.show',
            $pengadaan,
            "Barang diterima. {$aset->count()} aset baru dicatat (kode {$aset->first()?->kode} s.d. {$aset->last()?->kode})."
        );
    }

    public function bayar(BayarPengadaanRequest $request, Pengadaan $pengadaan): RedirectResponse
    {
        $jurnal = $this->service->bayar(
            $pengadaan,
            $request->validated('tanggal_dibayar'),
            $request->validated('nomor_bukti_bayar'),
            $request->user(),
        );

        return $this->berhasil('transaksi.pengadaan.show', $pengadaan, "Pengadaan {$pengadaan->nomor} sudah dibayar. Jurnal {$jurnal->nomor} dibentuk otomatis.");
    }

    /** @return array<string, mixed> */
    private function pilihan(): array
    {
        return [
            'pilihanSumberDana' => SumberDana::query()->aktif()->orderBy('nama')->get(),
            'pilihanKategori' => KategoriAset::query()->aktif()->orderBy('nama')->get(),
            'pilihanRuangan' => Ruangan::query()->aktif()->orderBy('nama')->get(),
        ];
    }
}
