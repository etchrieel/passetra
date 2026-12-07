<?php

namespace App\Http\Controllers;

use App\Enums\JenisJurnal;
use App\Exports\LaporanExcel;
use App\Models\KategoriAset;
use App\Models\LogAktivitas;
use App\Services\LaporanService;
use App\Services\PenomoranService;
use App\Support\FilterPeriode;
use App\Support\Kop;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laporan akuntansi (Nilai aset, Jurnal umum, Penyusutan) dan Laporan
 * manajemen aset. Setiap laporan: filter periode (rentang + pilihan cepat)
 * dan tombol Cetak dengan pilihan PDF (A4 potret, kop sekolah) atau Excel.
 * ?format=pdf|excel → unduh; tanpa format → tampilan layar.
 */
class LaporanController extends Controller
{
    public function __construct(private readonly LaporanService $laporan) {}

    public function index(): View
    {
        return view('laporan.index');
    }

    public function nilaiAset(Request $request): View|Response
    {
        $periode = $this->periode($request);
        $kategori = $request->integer('kategori') ?: null;
        $data = $this->laporan->nilaiAset($periode->dari, $periode->sampai, $kategori);
        $judul = 'Laporan Nilai Aset';

        return $this->keluaran($request, 'nilai-aset', $judul, $periode, $data, fn () => LaporanExcel::nilaiAset($data, $periode->label()), [
            'pilihanKategori' => KategoriAset::query()->orderBy('nama')->pluck('nama', 'id')->all(),
        ]);
    }

    public function jurnalUmum(Request $request): View|Response
    {
        $periode = $this->periode($request);
        $data = $this->laporan->jurnalUmum($periode->dari, $periode->sampai, $request->query('jenis'));

        return $this->keluaran($request, 'jurnal-umum', 'Laporan Jurnal Umum', $periode, $data, fn () => LaporanExcel::jurnalUmum($data, $periode->label()), [
            'pilihanJenis' => JenisJurnal::pilihan(),
        ]);
    }

    public function penyusutan(Request $request): View|Response
    {
        $periode = $this->periode($request);
        $kategori = $request->integer('kategori') ?: null;
        $data = $this->laporan->penyusutan($periode->dari, $periode->sampai, $kategori);

        return $this->keluaran($request, 'penyusutan', 'Laporan Penyusutan Aset', $periode, $data, fn () => LaporanExcel::penyusutan($data, $periode->label()), [
            'pilihanKategori' => KategoriAset::query()->orderBy('nama')->pluck('nama', 'id')->all(),
        ]);
    }

    public function manajemenAset(Request $request): View|Response
    {
        $periode = $this->periode($request);
        $data = $this->laporan->manajemenAset($periode->dari, $periode->sampai);

        return $this->keluaran($request, 'manajemen-aset', 'Laporan Manajemen Aset', $periode, $data, null, [
            'penandaTangan' => Kop::penandaTangan(),
        ], resmi: true);
    }

    /* ------------------------------------------------------------------ */

    /**
     * Laporan selalu punya rentang. Default: bulan berjalan.
     */
    private function periode(Request $request): FilterPeriode
    {
        $periode = FilterPeriode::dariRequest($request);

        if (! $periode->aktif()) {
            [$dari, $sampai] = FilterPeriode::rentangCepat('bulan_ini');

            return new FilterPeriode($dari, $sampai, 'bulan_ini');
        }

        return $periode;
    }

    /**
     * @param  callable|null  $excel  pembuat LaporanExcel; null = dibuat setelah nomor laporan (dokumen resmi)
     * @param  array<string, mixed>  $tambahan
     */
    private function keluaran(
        Request $request,
        string $jenis,
        string $judul,
        FilterPeriode $periode,
        array $data,
        ?callable $excel,
        array $tambahan = [],
        bool $resmi = false,
    ): View|Response {
        $format = $request->query('format');

        // Pratinjau dokumen resmi di halaman (iframe): HTML template PDF tanpa nomor laporan.
        if ($format === 'pratinjau') {
            return response()->view("laporan.pdf.{$jenis}", array_merge([
                'judul' => $judul,
                'periode' => $periode,
                'data' => $data,
                'nomor' => null,
                'pratinjau' => true,
            ], $tambahan));
        }

        if (! in_array($format, ['pdf', 'excel'], true)) {
            return view("laporan.{$jenis}", array_merge([
                'judul' => $judul,
                'periode' => $periode,
                'data' => $data,
            ], $tambahan));
        }

        abort_unless($request->user()->can('laporan.cetak'), 403, 'Anda tidak memiliki izin mencetak laporan.');

        // Dokumen resmi mendapat nomor laporan saat dicetak.
        // ASUMSI: setiap pencetakan mendapat nomor baru (format di config passetra.penomoran.laporan).
        $nomor = $resmi ? app(PenomoranService::class)->berikutnya('laporan', Carbon::now()) : null;

        LogAktivitas::catat('cetak_laporan', null, "Mencetak {$judul} ({$format}) periode {$periode->label()}".($nomor ? " nomor {$nomor}" : ''));

        $namaBerkas = LaporanExcel::namaBerkas(str($judul)->slug()->toString(), ($periode->dari ?? 'awal').'_'.($periode->sampai ?? 'kini'), $format === 'pdf' ? 'pdf' : 'xlsx');

        if ($format === 'excel') {
            $berkas = $excel ? $excel() : LaporanExcel::manajemenAset($data, $periode->label(), (string) $nomor);

            return Excel::download($berkas, $namaBerkas);
        }

        $pdf = Pdf::loadView("laporan.pdf.{$jenis}", array_merge([
            'judul' => $judul,
            'periode' => $periode,
            'data' => $data,
            'nomor' => $nomor,
        ], $tambahan))->setPaper('a4', 'portrait');

        $pdf->render();
        $pdf->getDomPDF()->getCanvas()->page_text(470, 815, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', 'DejaVu Sans', 7, [0.4, 0.43, 0.48]);

        return $pdf->download($namaBerkas);
    }
}
