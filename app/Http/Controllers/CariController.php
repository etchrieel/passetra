<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Jurnal;
use App\Models\Peminjam;
use App\Models\Peminjaman;
use App\Models\Pengadaan;
use App\Models\Penghapusan;
use App\Models\Perbaikan;
use App\Models\Ruangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pencarian global (bilah atas): aset, ruangan, peminjam, dan nomor transaksi.
 * Bila kata kunci tepat sama dengan satu kode/nomor, langsung dibuka.
 */
class CariController extends Controller
{
    private const BATAS = 8;

    public function __invoke(Request $request): View|RedirectResponse
    {
        $q = trim((string) $request->query('q'));
        $user = $request->user();
        $hasil = [];

        if (mb_strlen($q) >= 2) {
            $sumber = [
                ['Aset', 'aset.lihat', Aset::class, ['kode', 'nama', 'merek', 'nomor_seri'], 'kode', fn ($m) => $m->kode, fn ($m) => $m->nama.' · '.$m->status->label(), fn ($m) => route('master.aset.show', $m)],
                ['Ruangan', 'ruangan.lihat', Ruangan::class, ['kode', 'nama', 'gedung'], 'kode', fn ($m) => $m->kode, fn ($m) => $m->nama, fn ($m) => route('master.aset.index', ['ruangan' => $m->id])],
                ['Peminjam', 'peminjam.lihat', Peminjam::class, ['nomor_induk', 'nama'], 'nomor_induk', fn ($m) => $m->nama, fn ($m) => $m->jenis->label().' · '.$m->nomor_induk, fn ($m) => route('master.peminjam.show', $m)],
                ['Pengadaan', 'pengadaan.lihat', Pengadaan::class, ['nomor', 'unit_pemohon'], 'nomor', fn ($m) => $m->nomor, fn ($m) => $m->unit_pemohon.' · '.$m->status->label(), fn ($m) => route('transaksi.pengadaan.show', $m)],
                ['Peminjaman', 'peminjaman.lihat', Peminjaman::class, ['nomor'], 'nomor', fn ($m) => $m->nomor, fn ($m) => $m->statusTampilan()['label'], fn ($m) => route('transaksi.peminjaman.show', $m)],
                ['Perbaikan', 'perbaikan.lihat', Perbaikan::class, ['nomor', 'keluhan'], 'nomor', fn ($m) => $m->nomor, fn ($m) => $m->status->label(), fn ($m) => route('transaksi.perbaikan.show', $m)],
                ['Penghapusan', 'penghapusan.lihat', Penghapusan::class, ['nomor'], 'nomor', fn ($m) => $m->nomor, fn ($m) => $m->status->label(), fn ($m) => route('transaksi.penghapusan.show', $m)],
                ['Jurnal', 'jurnal.lihat', Jurnal::class, ['nomor', 'nomor_sumber'], 'nomor', fn ($m) => $m->nomor, fn ($m) => $m->keterangan, fn ($m) => route('jurnal.show', $m)],
            ];

            foreach ($sumber as [$kelompok, $izin, $kelas, $kolom, $kolomTepat, $judul, $keterangan, $url]) {
                if (! $user->can($izin)) {
                    continue;
                }

                $tepat = $kelas::query()->where($kolomTepat, $q)->first();
                if ($tepat) {
                    return redirect()->to($url($tepat));
                }

                $data = $kelas::query()
                    ->where(fn ($w) => collect($kolom)->each(fn ($k) => $w->orWhere($k, 'like', "%{$q}%")))
                    ->limit(self::BATAS)
                    ->get();

                if ($data->isNotEmpty()) {
                    $hasil[$kelompok] = $data->map(fn ($m) => [
                        'judul' => $judul($m),
                        'keterangan' => $keterangan($m),
                        'url' => $url($m),
                    ]);
                }
            }
        }

        return view('cari', ['q' => $q, 'hasil' => $hasil]);
    }
}
