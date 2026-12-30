<?php

namespace App\Http\Controllers\Master;

use App\Enums\AsalAset;
use App\Enums\KondisiAset;
use App\Enums\StatusAset;
use App\Exceptions\AturanBisnisException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\AsetRequest;
use App\Models\Aset;
use App\Models\KategoriAset;
use App\Models\Ruangan;
use App\Models\SumberDana;
use App\Services\PenomoranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Master data aset. Menambah aset di sini = aset lama (saldo awal).
 * Aset hasil pengadaan dibuat otomatis saat barang diterima.
 */
class AsetController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Aset::class);

        $aset = Aset::query()
            ->with(['kategori', 'ruangan'])
            ->withSum('penyusutan', 'nilai')
            ->cari($request->query('cari'))
            ->diKategori($request->integer('kategori') ?: null)
            ->diRuangan($request->integer('ruangan') ?: null)
            ->status($request->query('status'))
            ->kondisi($request->query('kondisi'))
            ->when($request->filled('asal'), fn ($q) => $q->where('asal', $request->query('asal')))
            ->orderBy('kode')
            ->paginate($this->perHalaman())
            ->withQueryString();

        return view('master.aset.index', array_merge(['aset' => $aset], $this->pilihan()));
    }

    public function show(Aset $aset): View
    {
        $this->authorize('view', $aset);

        $aset->load(['kategori', 'ruangan', 'sumberDana', 'pengadaanDetail.pengadaan', 'rekomendasiTerakhir']);

        return view('master.aset.show', [
            'aset' => $aset,
            'peminjaman' => $aset->peminjaman()->with('peminjam')->latest('tanggal_pinjam')->limit(20)->get(),
            'perbaikan' => $aset->perbaikan()->latest('tanggal_lapor')->limit(20)->get(),
            // Riwayat per tahun; baris bulanan lama (YYYY-MM) digabung ke tahunnya.
            'penyusutan' => $aset->penyusutan()->orderBy('tanggal')->orderBy('id')->get()
                ->groupBy(fn ($p) => substr($p->periode, 0, 4))
                ->map(fn ($baris, $tahun) => [
                    'tahun' => (string) $tahun,
                    'nilai' => $baris->sum('nilai'),
                    'akumulasi_sesudah' => $baris->last()->akumulasi_sesudah,
                    'nilai_buku_sesudah' => $baris->last()->nilai_buku_sesudah,
                ])->sortKeysDesc()->values(),
            'penghapusan' => $aset->penghapusan()->latest()->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Aset::class);

        return view('master.aset.form', array_merge([
            'aset' => new Aset([
                'asal' => AsalAset::SaldoAwal,
                'kondisi' => KondisiAset::Baik,
                'nilai_residu' => 0,
                'akumulasi_penyusutan_awal' => 0,
            ]),
            'nilaiTerkunci' => false,
        ], $this->pilihan()));
    }

    public function store(AsetRequest $request, PenomoranService $penomoran): RedirectResponse
    {
        $aset = DB::transaction(function () use ($request, $penomoran) {
            $data = $request->dataAset();

            if (empty($data['kode'])) {
                $kategori = KategoriAset::query()->findOrFail($data['kategori_aset_id']);
                $data['kode'] = $penomoran->berikutnya('aset', Carbon::parse($data['tanggal_perolehan']), ['KATEGORI' => $kategori->kode]);
            }

            $data['dibuat_oleh'] = $request->user()->id;

            return Aset::create($data);
        });

        return $this->berhasil('master.aset.show', $aset, "Aset {$aset->kode} – {$aset->nama} ditambahkan.");
    }

    public function edit(Aset $aset): View
    {
        $this->authorize('update', $aset);

        return view('master.aset.form', array_merge([
            'aset' => $aset,
            'nilaiTerkunci' => ! $aset->nilaiBolehDiubah(),
        ], $this->pilihan()));
    }

    public function update(AsetRequest $request, Aset $aset): RedirectResponse
    {
        $aset->update($request->dataAset());

        return $this->berhasil('master.aset.show', $aset, "Aset {$aset->kode} diperbarui.");
    }

    public function destroy(Aset $aset): RedirectResponse
    {
        $this->authorize('delete', $aset);

        if (! $aset->nilaiBolehDiubah()) {
            throw new AturanBisnisException(
                "Aset {$aset->kode} berasal dari pengadaan atau sudah memiliki transaksi/penyusutan sehingga tidak dapat dihapus dari master data. "
                .'Gunakan menu Transaksi → Penghapusan untuk menghapus aset secara resmi.'
            );
        }

        $aset->delete();

        return $this->berhasil('master.aset.index', [], "Aset {$aset->kode} dihapus dari master data.");
    }

    /** @return array<string, mixed> */
    private function pilihan(): array
    {
        return [
            'pilihanKategori' => KategoriAset::query()->aktif()->orderBy('nama')->get(),
            'pilihanRuangan' => Ruangan::query()->aktif()->orderBy('nama')->get(),
            'pilihanSumberDana' => SumberDana::query()->aktif()->orderBy('nama')->get(),
            'pilihanStatus' => StatusAset::pilihan(),
            'pilihanKondisi' => KondisiAset::pilihan(),
            'pilihanAsal' => AsalAset::pilihan(),
        ];
    }
}
