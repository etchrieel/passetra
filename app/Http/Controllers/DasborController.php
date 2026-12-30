<?php

namespace App\Http\Controllers;

use App\Enums\HasilRekomendasi;
use App\Enums\StatusAset;
use App\Enums\StatusPeminjaman;
use App\Enums\StatusPengadaan;
use App\Models\Akun;
use App\Models\Aset;
use App\Models\Jurnal;
use App\Models\KategoriAset;
use App\Models\Peminjam;
use App\Models\Peminjaman;
use App\Models\Pengadaan;
use App\Models\Penyusutan;
use App\Models\Perbaikan;
use App\Models\Ruangan;
use App\Models\SumberDana;
use App\Services\PenyusutanService;
use App\Support\AntreanTugas;
use App\Support\TahunAjaran;
use App\Support\Uang;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Dasbor (prototipe S0): sapaan + aksi cepat, kartu statistik, antrean
 * "Perlu tindakan" sesuai peran, kondisi aset (donat), peminjaman per bulan
 * (batang), jatuh tempo pengembalian, saldo sumber dana, jurnal terbaru.
 */
class DasborController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $hariIni = Carbon::today();

        // ---- Aset per status ----
        $perStatus = Aset::query()->selectRaw('status, count(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');
        $jumlah = fn (StatusAset $s) => (int) ($perStatus[$s->value] ?? 0);
        $aktif = $jumlah(StatusAset::Tersedia) + $jumlah(StatusAset::Dipinjam) + $jumlah(StatusAset::Perbaikan) + $jumlah(StatusAset::RusakBerat);

        $kondisi = collect([
            ['label' => 'Siap dipakai', 'jumlah' => $jumlah(StatusAset::Tersedia), 'warna' => '#15803D', 'status' => StatusAset::Tersedia],
            ['label' => 'Dipinjam', 'jumlah' => $jumlah(StatusAset::Dipinjam), 'warna' => '#1D4ED8', 'status' => StatusAset::Dipinjam],
            ['label' => 'Perbaikan', 'jumlah' => $jumlah(StatusAset::Perbaikan), 'warna' => '#B45309', 'status' => StatusAset::Perbaikan],
            ['label' => 'Rusak berat', 'jumlah' => $jumlah(StatusAset::RusakBerat), 'warna' => '#B61B23', 'status' => StatusAset::RusakBerat],
        ])->map(fn ($k) => $k + ['persen' => $aktif > 0 ? round($k['jumlah'] / $aktif * 100, 1) : 0.0]);

        // ---- Nilai aset ----
        $asetAktif = Aset::query()->where('status', '!=', StatusAset::Dihapus->value);
        $perolehanSen = Uang::keSen((clone $asetAktif)->sum('nilai_perolehan'));
        $akumulasiSen = Uang::keSen((clone $asetAktif)->sum('akumulasi_penyusutan_awal'))
            + Uang::keSen(DB::table('penyusutan')->join('aset', 'aset.id', '=', 'penyusutan.aset_id')
                ->where('aset.status', '!=', StatusAset::Dihapus->value)->sum('penyusutan.nilai'));

        // ---- Peminjaman per bulan (5 bulan terakhir) ----
        $bulan = collect(range(4, 0))->map(function (int $mundur) use ($hariIni) {
            $awal = $hariIni->copy()->startOfMonth()->subMonths($mundur);

            return [
                'label' => $awal->translatedFormat('M'),
                'periode' => $awal->translatedFormat('F Y'),
                'jumlah' => Peminjaman::query()
                    ->where('status', '!=', StatusPeminjaman::Ditolak->value)
                    ->whereBetween('tanggal_pinjam', [$awal->toDateString(), $awal->copy()->endOfMonth()->toDateString()])
                    ->count(),
                'kini' => $mundur === 0,
            ];
        });

        // ---- Jatuh tempo: terlambat + 7 hari ke depan ----
        $jatuhTempo = Peminjaman::query()
            ->with(['peminjam', 'aset'])
            ->where('status', StatusPeminjaman::Dipinjam->value)
            ->whereDate('tanggal_jatuh_tempo', '<=', $hariIni->copy()->addDays(7)->toDateString())
            ->orderBy('tanggal_jatuh_tempo')
            ->limit(6)
            ->get();

        // ---- Saldo sumber dana (saldo manual) & dana terikat pengadaan berjalan ----
        $sumberDana = SumberDana::query()->aktif()->orderByDesc('saldo')->limit(3)->get()->map(function (SumberDana $sd) {
            $terikat = $sd->pengadaan()->whereIn('status', [StatusPengadaan::Diajukan->value, StatusPengadaan::Disetujui->value, StatusPengadaan::BarangDiterima->value]);

            return [
                'nama' => $sd->nama,
                'saldo' => (float) $sd->saldo,
                'terikat' => (float) (clone $terikat)->sum('total'),
                'jumlah_pengadaan' => (clone $terikat)->count(),
            ];
        });

        $tugas = AntreanTugas::untuk($user);
        $tahunPenyusutan = PenyusutanService::tahunLalu();

        return view('dasbor', [
            'sapaan' => match (true) {
                now()->hour < 11 => 'Selamat pagi',
                now()->hour < 15 => 'Selamat siang',
                now()->hour < 18 => 'Selamat sore',
                default => 'Selamat malam',
            },
            'namaDepan' => strtok($user->name, ' '),
            'tanggal' => $hariIni->translatedFormat('l, d F Y').' · TA '.TahunAjaran::label(),
            'tugas' => $tugas,
            'jumlahTugas' => array_sum(array_column($tugas, 'jumlah')),
            'stat' => [
                'aktif' => $aktif,
                'siap' => $jumlah(StatusAset::Tersedia),
                'persenSiap' => $kondisi[0]['persen'],
                'dipinjam' => $jumlah(StatusAset::Dipinjam),
                'terlambat' => Peminjaman::query()->terlambat()->count(),
                'perbaikan' => $jumlah(StatusAset::Perbaikan),
                'perbaikanLama' => Perbaikan::query()->berjalan()->whereDate('tanggal_lapor', '<=', $hariIni->copy()->subDays(14)->toDateString())->count(),
                'rusakBerat' => $jumlah(StatusAset::RusakBerat),
                'disarankanDihapus' => Aset::query()->whereIn('status', [StatusAset::Tersedia->value, StatusAset::RusakBerat->value])
                    ->whereHas('rekomendasiTerakhir', fn ($q) => $q->where('hasil', HasilRekomendasi::DisarankanDihapus->value))->count(),
                'perolehan' => $perolehanSen / 100,
                'buku' => ($perolehanSen - $akumulasiSen) / 100,
            ],
            'kondisi' => $kondisi,
            'bulan' => $bulan,
            'jatuhTempo' => $jatuhTempo,
            'sumberDana' => $sumberDana,
            'jurnalTerbaru' => $user->can('jurnal.lihat') ? Jurnal::query()->diposting()->latest('id')->limit(3)->get() : collect(),
            'jurnalDraf' => $user->can('jurnal.lihat') ? Jurnal::query()->draf()->count() : 0,
            'penyusutanBulanLalu' => [
                'periode' => $tahunPenyusutan,
                // Pengingat hanya bila tahun lalu memang ada aset yang perlu disusutkan.
                'jumlah' => Penyusutan::query()->periode($tahunPenyusutan)->count()
                    ?: (int) ! \App\Models\Aset::query()->dapatDisusutkan()->whereYear('tanggal_perolehan', '<', (int) $tahunPenyusutan)->exists(),
            ],
            'langkahAwal' => [
                ['Akun (COA)', 'Akun aset tetap, akumulasi, beban, kerugian penghapusan, dan bank/kas.', 'master.akun.index', 'akun.lihat', Akun::query()->exists()],
                ['Sumber dana', 'Sumber dana beserta akun bank dan saldonya.', 'master.sumber-dana.index', 'sumber_dana.lihat', SumberDana::query()->exists()],
                ['Kategori aset', 'Umur ekonomis dan akun jurnal setiap kategori.', 'master.kategori-aset.index', 'kategori_aset.lihat', KategoriAset::query()->exists()],
                ['Ruangan', 'Ruangan tempat aset berada.', 'master.ruangan.index', 'ruangan.lihat', Ruangan::query()->exists()],
                ['Peminjam', 'Siswa, guru, dan tenaga kependidikan (bisa impor Excel).', 'master.peminjam.index', 'peminjam.lihat', Peminjam::query()->exists()],
                ['Aset lama', 'Aset yang sudah dimiliki sebelum sistem dipakai (bisa impor Excel).', 'master.aset.index', 'aset.lihat', Aset::query()->exists()],
            ],
        ]);
    }
}
