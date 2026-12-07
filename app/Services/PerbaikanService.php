<?php

namespace App\Services;

use App\Enums\JenisJurnal;
use App\Enums\KondisiAset;
use App\Enums\StatusAset;
use App\Enums\StatusPerbaikan;
use App\Exceptions\AturanBisnisException;
use App\Models\Aset;
use App\Models\Jurnal;
use App\Models\Perbaikan;
use App\Models\User;
use App\Support\Uang;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Siklus perbaikan: Dilaporkan → Dikirim ke teknisi → Selesai diperbaiki /
 * Tidak dapat diperbaiki.
 *
 * Biaya > 0 membentuk jurnal (Dr Beban pemeliharaan & perbaikan, Kr Kas/Bank
 * sumber dana) dalam transaksi yang sama. DITETAPKAN SEKOLAH: bila akun belum
 * diatur, perbaikan tetap tersimpan dan jurnalnya berstatus Draf.
 */
class PerbaikanService
{
    public function __construct(
        private readonly PenomoranService $penomoran,
        private readonly JournalService $jurnal,
    ) {}

    /** @param  array<string, mixed>  $data  aset_id, tanggal_lapor, pelapor, keluhan */
    public function lapor(array $data, User $oleh): Perbaikan
    {
        return DB::transaction(function () use ($data, $oleh) {
            $aset = $this->kunciAset((int) $data['aset_id']);
            $this->pastikanAsetDapatDilaporkan($aset);

            $perbaikan = new Perbaikan([
                'nomor' => $this->penomoran->berikutnya('perbaikan', Carbon::parse($data['tanggal_lapor'])),
                'aset_id' => $aset->id,
                'tanggal_lapor' => $data['tanggal_lapor'],
                'pelapor' => $data['pelapor'] ?? null,
                'keluhan' => $data['keluhan'],
                'dibuat_oleh' => $oleh->id,
            ]);
            $perbaikan->save();

            return $perbaikan;
        });
    }

    /** Hanya saat Dilaporkan. */
    public function perbarui(Perbaikan $perbaikan, array $data): Perbaikan
    {
        return DB::transaction(function () use ($perbaikan, $data) {
            $perbaikan = $this->kunci($perbaikan);
            $this->pastikanDilaporkan($perbaikan, 'diubah');

            if ((int) $data['aset_id'] !== $perbaikan->aset_id) {
                $aset = $this->kunciAset((int) $data['aset_id']);
                $this->pastikanAsetDapatDilaporkan($aset);
            }

            $perbaikan->fill([
                'aset_id' => (int) $data['aset_id'],
                'tanggal_lapor' => $data['tanggal_lapor'],
                'pelapor' => $data['pelapor'] ?? null,
                'keluhan' => $data['keluhan'],
            ])->save();

            return $perbaikan;
        });
    }

    public function hapus(Perbaikan $perbaikan): void
    {
        DB::transaction(function () use ($perbaikan) {
            $perbaikan = $this->kunci($perbaikan);
            $this->pastikanDilaporkan($perbaikan, 'dihapus');
            $perbaikan->delete();
        });
    }

    /** Dilaporkan → Dikirim ke teknisi; status aset menjadi Dalam perbaikan. */
    public function kirimKeTeknisi(Perbaikan $perbaikan, string $namaTeknisi, string $tanggalKirim): Perbaikan
    {
        return DB::transaction(function () use ($perbaikan, $namaTeknisi, $tanggalKirim) {
            $perbaikan = $this->kunci($perbaikan);
            $aset = $this->kunciAset($perbaikan->aset_id);

            if ($aset->status === StatusAset::Dipinjam) {
                throw new AturanBisnisException(
                    "Aset {$aset->kode} sedang dipinjam. Tandai peminjamannya sudah dikembalikan terlebih dahulu, lalu kirim ke teknisi."
                );
            }

            if (Carbon::parse($tanggalKirim)->lt($perbaikan->tanggal_lapor)) {
                throw new AturanBisnisException(
                    'Tanggal kirim tidak boleh sebelum tanggal lapor ('.$perbaikan->tanggal_lapor->format('d-m-Y').'). Perbaiki tanggal kirim.',
                    'tanggal_kirim'
                );
            }

            $perbaikan->transisiKe(StatusPerbaikan::DikirimKeTeknisi, [
                'nama_teknisi' => $namaTeknisi,
                'tanggal_kirim' => $tanggalKirim,
                'status_aset_sebelum' => $aset->status,
            ]);

            $aset->transisiKe(StatusAset::Perbaikan);

            return $perbaikan;
        });
    }

    /**
     * Dikirim ke teknisi → Selesai diperbaiki; aset kembali Tersedia.
     *
     * @param  array<string, mixed>  $data  tanggal_selesai, biaya, sumber_dana_id, hasil, kondisi_setelah
     * @return array{perbaikan: Perbaikan, jurnal: ?Jurnal}
     */
    public function selesai(Perbaikan $perbaikan, array $data, User $oleh): array
    {
        return $this->tutup($perbaikan, StatusPerbaikan::SelesaiDiperbaiki, $data, $oleh);
    }

    /**
     * Dikirim ke teknisi → Tidak dapat diperbaiki; aset menjadi Rusak berat.
     *
     * @param  array<string, mixed>  $data  tanggal_selesai, biaya, sumber_dana_id, hasil
     * @return array{perbaikan: Perbaikan, jurnal: ?Jurnal}
     */
    public function tidakDapatDiperbaiki(Perbaikan $perbaikan, array $data, User $oleh): array
    {
        $data['kondisi_setelah'] = KondisiAset::RusakBerat->value;

        return $this->tutup($perbaikan, StatusPerbaikan::TidakDapatDiperbaiki, $data, $oleh);
    }

    /* ------------------------------------------------------------------ */

    /** @return array{perbaikan: Perbaikan, jurnal: ?Jurnal} */
    private function tutup(Perbaikan $perbaikan, StatusPerbaikan $tujuan, array $data, User $oleh): array
    {
        return DB::transaction(function () use ($perbaikan, $tujuan, $data, $oleh) {
            $perbaikan = $this->kunci($perbaikan);
            $aset = $this->kunciAset($perbaikan->aset_id);

            $biayaSen = Uang::keSen($data['biaya'] ?? 0);
            if ($biayaSen < 0) {
                throw new AturanBisnisException('Biaya perbaikan tidak boleh negatif. Isi 0 bila tidak ada biaya.', 'biaya');
            }
            if ($biayaSen > 0 && empty($data['sumber_dana_id'])) {
                throw new AturanBisnisException(
                    'Biaya perbaikan lebih dari 0 sehingga sumber dana pembayaran wajib dipilih. Pilih sumber dana, atau isi biaya 0.',
                    'sumber_dana_id'
                );
            }

            $tanggalSelesai = Carbon::parse($data['tanggal_selesai']);
            if ($perbaikan->tanggal_kirim && $tanggalSelesai->lt($perbaikan->tanggal_kirim)) {
                throw new AturanBisnisException(
                    'Tanggal selesai tidak boleh sebelum tanggal kirim ('.$perbaikan->tanggal_kirim->format('d-m-Y').'). Perbaiki tanggal selesai.',
                    'tanggal_selesai'
                );
            }

            $kondisi = KondisiAset::tryFrom((string) ($data['kondisi_setelah'] ?? '')) ?? KondisiAset::Baik;

            $perbaikan->transisiKe($tujuan, [
                'tanggal_selesai' => $tanggalSelesai->toDateString(),
                'biaya' => Uang::dariSen($biayaSen),
                'sumber_dana_id' => $biayaSen > 0 ? (int) $data['sumber_dana_id'] : null,
                'hasil' => $data['hasil'] ?? null,
                'kondisi_setelah' => $kondisi,
                'diselesaikan_oleh' => $oleh->id,
            ]);

            $aset->kondisi = $kondisi;
            $aset->save();
            $aset->transisiKe($tujuan === StatusPerbaikan::SelesaiDiperbaiki ? StatusAset::Tersedia : StatusAset::RusakBerat);

            $jurnal = null;
            if ($biayaSen > 0) {
                $perbaikan->unsetRelations();
                $jurnal = $this->jurnal->bentuk(
                    $perbaikan,
                    JenisJurnal::Perbaikan,
                    $tanggalSelesai,
                    'Biaya perbaikan '.$perbaikan->nomor.' – aset '.$aset->kode,
                    $this->jurnal->barisPerbaikan($perbaikan),
                );
            }

            return ['perbaikan' => $perbaikan, 'jurnal' => $jurnal];
        });
    }

    private function kunci(Perbaikan $perbaikan): Perbaikan
    {
        return Perbaikan::query()->whereKey($perbaikan->getKey())->lockForUpdate()->firstOrFail();
    }

    private function kunciAset(int $asetId): Aset
    {
        return Aset::query()->whereKey($asetId)->lockForUpdate()->firstOrFail();
    }

    private function pastikanDilaporkan(Perbaikan $perbaikan, string $aksi): void
    {
        if ($perbaikan->status !== StatusPerbaikan::Dilaporkan) {
            throw new AturanBisnisException(
                "Perbaikan {$perbaikan->nomor} berstatus \"{$perbaikan->status->label()}\" sehingga tidak dapat {$aksi}. "
                ."Hanya perbaikan berstatus Dilaporkan yang dapat {$aksi}."
            );
        }
    }

    private function pastikanAsetDapatDilaporkan(Aset $aset): void
    {
        if ($aset->status === StatusAset::Dihapus) {
            throw new AturanBisnisException("Aset {$aset->kode} sudah dihapus sehingga tidak dapat diperbaiki. Pilih aset lain.", 'aset_id');
        }

        $berjalan = Perbaikan::query()->berjalan()->where('aset_id', $aset->id)->first();
        if ($berjalan) {
            throw new AturanBisnisException(
                "Aset {$aset->kode} masih memiliki perbaikan {$berjalan->nomor} yang belum selesai. Selesaikan perbaikan tersebut terlebih dahulu.",
                'aset_id'
            );
        }
    }
}
