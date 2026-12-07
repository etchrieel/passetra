<?php

namespace App\Http\Controllers\Master;

use App\Exports\TemplateImpor;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\ImporRequest;
use App\Models\Aset;
use App\Models\Peminjam;
use App\Services\Impor\ImporAsetLamaService;
use App\Services\Impor\ImporPeminjamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Impor data awal dari Excel: peminjam (siswa/guru/tenaga kependidikan)
 * dan aset lama. Jenis dari route: 'peminjam' | 'aset'.
 */
class ImporController extends Controller
{
    public function form(string $jenis): View
    {
        $this->otorisasi($jenis);

        return view('master.impor.form', ['jenis' => $jenis]);
    }

    public function templat(string $jenis): BinaryFileResponse
    {
        $this->otorisasi($jenis);

        return match ($jenis) {
            'peminjam' => Excel::download(TemplateImpor::peminjam(), 'templat-impor-peminjam.xlsx'),
            'aset' => Excel::download(TemplateImpor::asetLama(), 'templat-impor-aset-lama.xlsx'),
        };
    }

    public function proses(
        ImporRequest $request,
        string $jenis,
        ImporPeminjamService $peminjam,
        ImporAsetLamaService $aset,
    ): RedirectResponse {
        $berkas = $request->file('berkas');

        $hasil = match ($jenis) {
            'peminjam' => $peminjam->impor($berkas),
            'aset' => $aset->impor($berkas, $request->user()),
        };

        if (! $hasil->berhasil()) {
            return back()
                ->withErrors(['berkas' => $hasil->ringkasan()])
                ->with('galat_impor', $hasil->galat);
        }

        $tujuan = $jenis === 'peminjam' ? 'master.peminjam.index' : 'master.aset.index';

        return $this->berhasil($tujuan, [], $hasil->ringkasan());
    }

    private function otorisasi(string $jenis): void
    {
        match ($jenis) {
            'peminjam' => $this->authorize('impor', Peminjam::class),
            'aset' => $this->authorize('impor', Aset::class),
            default => abort(404),
        };
    }
}
