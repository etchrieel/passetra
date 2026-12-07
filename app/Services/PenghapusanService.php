<?php

namespace App\Services;

use App\Enums\JenisJurnal;
use App\Enums\StatusAset;
use App\Enums\StatusPenghapusan;
use App\Exceptions\AturanBisnisException;
use App\Models\Aset;
use App\Models\Jurnal;
use App\Models\Penghapusan;
use App\Models\RekomendasiPenghapusan;
use App\Models\User;
use App\Support\Uang;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Penghapusan aset: Sarpras mengusulkan (dibantu skor rekomendasi),
 * Kepala Sekolah memutuskan Disetujui / Ditolak. Saat disetujui, jurnal
 * penghapusan dibentuk dalam transaksi yang sama dan aset berstatus Dihapus.
 */
class PenghapusanService
{
    /** Status aset yang boleh dihapus. */
    private const STATUS_BOLEH = [StatusAset::Tersedia, StatusAset::RusakBerat];

    public function __construct(
        private readonly PenomoranService $penomoran,
        private readonly JournalService $jurnal,
    ) {}

    /** @param  array<string, mixed>  $data  aset_id, tanggal_usul, alasan, rekomendasi_penghapusan_id */
    public function usulkan(array $data, User $oleh): Penghapusan
    {
        return DB::transaction(function () use ($data, $oleh) {
            $aset = Aset::query()->whereKey((int) $data['aset_id'])->lockForUpdate()->firstOrFail();
            $this->pastikanAsetDapatDiusulkan($aset);

            $rekomendasiId = $this->rekomendasiSah($data['rekomendasi_penghapusan_id'] ?? null, $aset);

            $penghapusan = new Penghapusan([
                'nomor' => $this->penomoran->berikutnya('penghapusan', Carbon::parse($data['tanggal_usul'])),
                'aset_id' => $aset->id,
                'rekomendasi_penghapusan_id' => $rekomendasiId,
                'tanggal_usul' => $data['tanggal_usul'],
                'alasan' => $data['alasan'],
                'diusulkan_oleh' => $oleh->id,
            ]);
            $penghapusan->save();

            return $penghapusan;
        });
    }

    /** Hanya saat Diusulkan; aset tidak dapat diganti. */
    public function perbarui(Penghapusan $penghapusan, array $data): Penghapusan
    {
        return DB::transaction(function () use ($penghapusan, $data) {
            $penghapusan = $this->kunci($penghapusan);
            $this->pastikanDiusulkan($penghapusan, 'diubah');

            $penghapusan->fill([
                'tanggal_usul' => $data['tanggal_usul'],
                'alasan' => $data['alasan'],
                'rekomendasi_penghapusan_id' => $this->rekomendasiSah($data['rekomendasi_penghapusan_id'] ?? null, $penghapusan->aset),
            ])->save();

            return $penghapusan;
        });
    }

    public function hapus(Penghapusan $penghapusan): void
    {
        DB::transaction(function () use ($penghapusan) {
            $penghapusan = $this->kunci($penghapusan);
            $this->pastikanDiusulkan($penghapusan, 'dihapus');
            $penghapusan->delete();
        });
    }

    /**
     * Diusulkan → Disetujui (Kepala Sekolah). Nilai aset disalin per tanggal
     * penghapusan, jurnal dibentuk, aset menjadi Dihapus — semuanya satu transaksi.
     */
    public function setujui(Penghapusan $penghapusan, string $tanggalPenghapusan, ?string $catatan, User $oleh): Jurnal
    {
        return DB::transaction(function () use ($penghapusan, $tanggalPenghapusan, $catatan, $oleh) {
            $penghapusan = $this->kunci($penghapusan);
            $aset = Aset::query()->whereKey($penghapusan->aset_id)->lockForUpdate()->firstOrFail();
            $tanggal = Carbon::parse($tanggalPenghapusan);

            if ($tanggal->lt($penghapusan->tanggal_usul)) {
                throw new AturanBisnisException(
                    'Tanggal penghapusan tidak boleh sebelum tanggal usul ('.$penghapusan->tanggal_usul->format('d-m-Y').'). Perbaiki tanggal penghapusan.',
                    'tanggal_penghapusan'
                );
            }

            if (! in_array($aset->status, self::STATUS_BOLEH, true)) {
                throw new AturanBisnisException(
                    "Aset {$aset->kode} sedang berstatus \"{$aset->status->label()}\". Selesaikan peminjaman/perbaikannya terlebih dahulu, lalu setujui penghapusan."
                );
            }

            $periode = $tanggal->format('Y-m');
            $akumulasiSen = Uang::keSen($aset->akumulasiPenyusutan($periode));
            $perolehanSen = Uang::keSen($aset->nilai_perolehan);

            $penghapusan->transisiKe(StatusPenghapusan::Disetujui, [
                'disetujui_at' => now(),
                'disetujui_oleh' => $oleh->id,
                'tanggal_penghapusan' => $tanggal->toDateString(),
                'catatan_keputusan' => $catatan,
                'nilai_perolehan' => Uang::dariSen($perolehanSen),
                'akumulasi_penyusutan' => Uang::dariSen($akumulasiSen),
                'nilai_buku' => Uang::dariSen($perolehanSen - $akumulasiSen),
            ]);

            $aset->transisiKe(StatusAset::Dihapus);

            $penghapusan->unsetRelations();

            return $this->jurnal->bentuk(
                $penghapusan,
                JenisJurnal::Penghapusan,
                $tanggal,
                'Penghapusan aset '.$aset->kode.' – '.$aset->nama.' ('.$penghapusan->nomor.')',
                $this->jurnal->barisPenghapusan($penghapusan),
            );
        });
    }

    /** Diusulkan → Ditolak (Kepala Sekolah). Catatan keputusan wajib. */
    public function tolak(Penghapusan $penghapusan, string $catatan, User $oleh): Penghapusan
    {
        return DB::transaction(function () use ($penghapusan, $catatan, $oleh) {
            $penghapusan = $this->kunci($penghapusan);

            return $penghapusan->transisiKe(StatusPenghapusan::Ditolak, [
                'ditolak_at' => now(),
                'ditolak_oleh' => $oleh->id,
                'catatan_keputusan' => $catatan,
            ]);
        });
    }

    /* ------------------------------------------------------------------ */

    private function kunci(Penghapusan $penghapusan): Penghapusan
    {
        return Penghapusan::query()->whereKey($penghapusan->getKey())->lockForUpdate()->firstOrFail();
    }

    private function pastikanDiusulkan(Penghapusan $penghapusan, string $aksi): void
    {
        if ($penghapusan->status !== StatusPenghapusan::Diusulkan) {
            throw new AturanBisnisException(
                "Usulan penghapusan {$penghapusan->nomor} sudah diputuskan (\"{$penghapusan->status->label()}\") sehingga tidak dapat {$aksi}."
            );
        }
    }

    private function pastikanAsetDapatDiusulkan(Aset $aset): void
    {
        if (! in_array($aset->status, self::STATUS_BOLEH, true)) {
            throw new AturanBisnisException(
                "Aset {$aset->kode} berstatus \"{$aset->status->label()}\" sehingga belum dapat diusulkan dihapus. "
                .'Hanya aset Tersedia atau Rusak berat yang dapat diusulkan.',
                'aset_id'
            );
        }

        $aktif = Penghapusan::query()->menungguPersetujuan()->where('aset_id', $aset->id)->first();
        if ($aktif) {
            throw new AturanBisnisException(
                "Aset {$aset->kode} sudah diusulkan dihapus pada usulan {$aktif->nomor} yang menunggu keputusan. Buka usulan tersebut.",
                'aset_id'
            );
        }
    }

    private function rekomendasiSah(mixed $rekomendasiId, Aset $aset): ?int
    {
        if (empty($rekomendasiId)) {
            return null;
        }

        $rekomendasi = RekomendasiPenghapusan::query()->find((int) $rekomendasiId);
        if (! $rekomendasi || $rekomendasi->aset_id !== $aset->id) {
            throw new AturanBisnisException(
                'Rekomendasi yang dipilih bukan milik aset ini. Hitung ulang skor rekomendasi untuk aset tersebut.',
                'rekomendasi_penghapusan_id'
            );
        }

        return $rekomendasi->id;
    }
}
