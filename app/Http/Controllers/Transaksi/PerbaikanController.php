<?php

namespace App\Http\Controllers\Transaksi;

use App\Enums\KondisiAset;
use App\Enums\StatusJurnal;
use App\Enums\StatusPerbaikan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Transaksi\KirimPerbaikanRequest;
use App\Http\Requests\Transaksi\PerbaikanRequest;
use App\Http\Requests\Transaksi\SelesaikanPerbaikanRequest;
use App\Models\Perbaikan;
use App\Models\SumberDana;
use App\Services\PerbaikanService;
use App\Support\FilterPeriode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PerbaikanController extends Controller
{
    public function __construct(private readonly PerbaikanService $service) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Perbaikan::class);
        $periode = FilterPeriode::dariRequest($request);

        $perbaikan = Perbaikan::query()
            ->with(['aset.kategori', 'jurnal'])
            ->cari($request->query('cari'))
            ->status($request->query('status'))
            ->periode($periode->dari, $periode->sampai)
            ->when($request->query('jurnal') === 'draf', fn ($q) => $q->whereHas('jurnal', fn ($j) => $j->draf()))
            ->latest('tanggal_lapor')
            ->latest('id')
            ->paginate($this->perHalaman())
            ->withQueryString();

        return view('transaksi.perbaikan.index', [
            'perbaikan' => $perbaikan,
            'periode' => $periode,
            'pilihanStatus' => StatusPerbaikan::pilihan(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Perbaikan::class);

        return view('transaksi.perbaikan.form', [
            'perbaikan' => new Perbaikan([
                'tanggal_lapor' => now(),
                'aset_id' => $request->integer('aset') ?: null,
            ]),
        ]);
    }

    public function store(PerbaikanRequest $request): RedirectResponse
    {
        $perbaikan = $this->service->lapor($request->validated(), $request->user());

        return $this->berhasil('transaksi.perbaikan.show', $perbaikan, "Laporan perbaikan {$perbaikan->nomor} dicatat.");
    }

    public function show(Perbaikan $perbaikan): View
    {
        $this->authorize('view', $perbaikan);

        $perbaikan->load(['aset.kategori', 'sumberDana', 'jurnal.detail.akun', 'dibuatOleh', 'diselesaikanOleh']);

        return view('transaksi.perbaikan.show', [
            'perbaikan' => $perbaikan,
            'pilihanSumberDana' => SumberDana::query()->aktif()->orderBy('nama')->get(),
            'pilihanKondisi' => KondisiAset::pilihan(),
        ]);
    }

    public function edit(Perbaikan $perbaikan): View
    {
        $this->authorize('update', $perbaikan);

        return view('transaksi.perbaikan.form', ['perbaikan' => $perbaikan]);
    }

    public function update(PerbaikanRequest $request, Perbaikan $perbaikan): RedirectResponse
    {
        $perbaikan = $this->service->perbarui($perbaikan, $request->validated());

        return $this->berhasil('transaksi.perbaikan.show', $perbaikan, "Perbaikan {$perbaikan->nomor} diperbarui.");
    }

    public function destroy(Perbaikan $perbaikan): RedirectResponse
    {
        $this->authorize('delete', $perbaikan);
        $this->service->hapus($perbaikan);

        return $this->berhasil('transaksi.perbaikan.index', [], "Laporan perbaikan {$perbaikan->nomor} dihapus.");
    }

    public function kirim(KirimPerbaikanRequest $request, Perbaikan $perbaikan): RedirectResponse
    {
        $this->service->kirimKeTeknisi($perbaikan, $request->validated('nama_teknisi'), $request->validated('tanggal_kirim'));

        return $this->berhasil('transaksi.perbaikan.show', $perbaikan, "Aset dikirim ke {$request->validated('nama_teknisi')}.");
    }

    public function selesaikan(SelesaikanPerbaikanRequest $request, Perbaikan $perbaikan): RedirectResponse
    {
        $data = $request->validated();

        $hasil = $data['hasil_akhir'] === 'selesai'
            ? $this->service->selesai($perbaikan, $data, $request->user())
            : $this->service->tidakDapatDiperbaiki($perbaikan, $data, $request->user());

        $pesan = $data['hasil_akhir'] === 'selesai'
            ? "Perbaikan {$perbaikan->nomor} selesai; aset kembali tersedia."
            : "Perbaikan {$perbaikan->nomor} ditutup: tidak dapat diperbaiki; aset berstatus rusak berat.";

        $jurnal = $hasil['jurnal'];
        $redirect = redirect()->route('transaksi.perbaikan.show', $perbaikan);

        if ($jurnal && $jurnal->status === StatusJurnal::Draf) {
            // DITETAPKAN SEKOLAH: perbaikan tetap tersimpan, jurnal menunggu akun diatur.
            return $redirect->with('berhasil', $pesan)->with(
                'peringatan',
                "Jurnal {$jurnal->nomor} disimpan sebagai DRAF karena ".implode('; ', $jurnal->akunBelumDiatur())
                .' belum diatur. Atur akunnya di Master data; jurnal akan diposting otomatis setelah akun disimpan.'
            );
        }

        if ($jurnal) {
            $pesan .= " Jurnal {$jurnal->nomor} dibentuk otomatis.";
        }

        return $redirect->with('berhasil', $pesan);
    }
}
