<?php

namespace App\Services;

use App\Enums\JenisPeminjam;
use App\Enums\KondisiAset;
use App\Enums\StatusAset;
use App\Enums\StatusPeminjaman;
use App\Exceptions\AturanBisnisException;
use App\Models\Aset;
use App\Models\Peminjam;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Siklus peminjaman: Diajukan → Disetujui → Dipinjam → Sudah dikembalikan
 * (atau Ditolak). Pengembalian adalah perubahan status. Tidak membentuk jurnal.
 *
 * Aturan:
 * - lama pinjam maksimal per jenis peminjam (DITETAPKAN SEKOLAH: 3 hari);
 * - satu aset tidak boleh berada di dua peminjaman aktif yang rentang
 *   tanggalnya bertumpuk (diperiksa di Form Request dan diulang di sini
 *   dengan penguncian baris aset);
 * - penanggung jawab (opsional) harus peminjam berjenis Guru.
 */
class PeminjamanService
{
    /** Status aset yang tidak dapat dipinjam sama sekali. */
    private const STATUS_TERLARANG = [StatusAset::Dihapus, StatusAset::RusakBerat, StatusAset::Perbaikan];

    public function __construct(private readonly PenomoranService $penomoran) {}

    /**
     * Periksa semua aturan peminjaman. Dipakai Form Request (tanpa kunci) dan
     * service (dengan kunci). Melempar ValidationException agar pesan muncul
     * di bawah isian yang salah.
     *
     * @param  array<int, int>  $asetIds
     *
     * @throws ValidationException
     */
    public function periksa(
        int $peminjamId,
        ?int $penanggungJawabId,
        string $tanggalPinjam,
        string $tanggalJatuhTempo,
        array $asetIds,
        ?int $kecualiPeminjamanId = null,
        bool $kunci = false,
    ): void {
        $galat = [];

        $peminjam = Peminjam::query()->find($peminjamId);
        if (! $peminjam || ! $peminjam->aktif) {
            throw ValidationException::withMessages([
                'peminjam_id' => 'Peminjam tidak ditemukan atau tidak aktif. Pilih peminjam aktif, atau aktifkan di Master data → Peminjam.',
            ]);
        }

        $mulai = Carbon::parse($tanggalPinjam)->startOfDay();
        $tempo = Carbon::parse($tanggalJatuhTempo)->startOfDay();

        if ($tempo->lt($mulai)) {
            $galat['tanggal_jatuh_tempo'] = 'Tanggal jatuh tempo lebih awal dari tanggal pinjam. Isi tanggal jatuh tempo yang sama atau sesudah tanggal pinjam.';
        } else {
            $lama = (int) $mulai->diffInDays($tempo) + 1;
            $maks = config('passetra.peminjaman.lama_pinjam_maksimal_hari.'.$peminjam->jenis->value);
            if ($maks !== null && $lama > (int) $maks) {
                $batas = $mulai->copy()->addDays((int) $maks - 1)->translatedFormat('d F Y');
                $galat['tanggal_jatuh_tempo'] = "Lama pinjam {$lama} hari melebihi batas {$maks} hari untuk {$peminjam->jenis->label()}. "
                    ."Isi tanggal jatuh tempo paling lambat {$batas}.";
            }
        }

        if ($peminjam->jenis === JenisPeminjam::Siswa) {
            if ($penanggungJawabId) {
                $pj = Peminjam::query()->find($penanggungJawabId);
                if (! $pj || $pj->jenis !== JenisPeminjam::Guru || ! $pj->aktif) {
                    $galat['penanggung_jawab_id'] = 'Penanggung jawab harus guru yang aktif. Pilih guru dari daftar, atau kosongkan isian ini.';
                }
            } elseif (config('passetra.peminjaman.siswa_wajib_penanggung_jawab')) {
                $galat['penanggung_jawab_id'] = 'Peminjaman oleh siswa wajib memiliki guru penanggung jawab. Pilih guru penanggung jawab.';
            }
        }

        $asetIds = array_values(array_unique(array_map('intval', $asetIds)));
        if ($asetIds === []) {
            $galat['aset_ids'] = 'Belum ada aset yang dipilih. Tambahkan minimal satu aset ke daftar peminjaman.';
        } else {
            $query = Aset::query()->with('kategori')->whereIn('id', $asetIds)->orderBy('id');
            if ($kunci) {
                $query->lockForUpdate();
            }
            $daftarAset = $query->get();

            if ($daftarAset->count() !== count($asetIds)) {
                $galat['aset_ids'] = 'Sebagian aset yang dipilih tidak ditemukan. Muat ulang halaman lalu pilih aset kembali.';
            }

            $kategoriSiswa = config('passetra.peminjaman.kategori_boleh_dipinjam_siswa', []);
            $pesanAset = [];

            foreach ($daftarAset as $aset) {
                if (in_array($aset->status, self::STATUS_TERLARANG, true)) {
                    $pesanAset[] = "Aset {$aset->kode} berstatus \"{$aset->status->label()}\" sehingga tidak dapat dipinjam. Hapus aset ini dari daftar.";

                    continue;
                }

                if ($peminjam->jenis === JenisPeminjam::Siswa && $kategoriSiswa !== [] && ! in_array($aset->kategori->kode, $kategoriSiswa, true)) {
                    $pesanAset[] = "Aset {$aset->kode} (kategori {$aset->kategori->nama}) tidak boleh dipinjam siswa. Pilih aset dari kategori lain.";

                    continue;
                }

                $bentrok = Peminjaman::query()
                    ->aktif()
                    ->bertumpuk($mulai->toDateString(), $tempo->toDateString())
                    ->untukAset($aset->id)
                    ->when($kecualiPeminjamanId, fn ($q) => $q->whereKeyNot($kecualiPeminjamanId))
                    ->first();

                if ($bentrok) {
                    $pesanAset[] = "Aset {$aset->kode} sudah ada di peminjaman {$bentrok->nomor} "
                        .'('.$bentrok->tanggal_pinjam->format('d-m-Y').' s.d. '.$bentrok->tanggal_jatuh_tempo->format('d-m-Y').'). '
                        .'Pilih aset lain atau ubah tanggal pinjam.';
                }
            }

            if ($pesanAset !== []) {
                $galat['aset_ids'] = implode(' ', $pesanAset);
            }
        }

        if ($galat !== []) {
            throw ValidationException::withMessages($galat);
        }
    }

    /**
     * @param  array<string, mixed>  $data  peminjam_id, penanggung_jawab_id, keperluan, tanggal_pengajuan, tanggal_pinjam, tanggal_jatuh_tempo
     * @param  array<int, int>  $asetIds
     */
    public function buat(array $data, array $asetIds, User $oleh): Peminjaman
    {
        return DB::transaction(function () use ($data, $asetIds, $oleh) {
            $data = $this->normalisasi($data);
            $this->periksa($data['peminjam_id'], $data['penanggung_jawab_id'], $data['tanggal_pinjam'], $data['tanggal_jatuh_tempo'], $asetIds, null, true);

            $peminjaman = new Peminjaman(array_merge($data, [
                'nomor' => $this->penomoran->berikutnya('peminjaman', Carbon::parse($data['tanggal_pengajuan'])),
                'dibuat_oleh' => $oleh->id,
            ]));
            $peminjaman->save();

            foreach (array_unique($asetIds) as $asetId) {
                $peminjaman->detail()->create(['aset_id' => (int) $asetId]);
            }

            return $peminjaman->refresh();
        });
    }

    /** Hanya saat Diajukan. */
    public function perbarui(Peminjaman $peminjaman, array $data, array $asetIds): Peminjaman
    {
        return DB::transaction(function () use ($peminjaman, $data, $asetIds) {
            $peminjaman = $this->kunci($peminjaman);
            $this->pastikanDiajukan($peminjaman, 'diubah');

            $data = $this->normalisasi($data);
            $this->periksa($data['peminjam_id'], $data['penanggung_jawab_id'], $data['tanggal_pinjam'], $data['tanggal_jatuh_tempo'], $asetIds, $peminjaman->id, true);

            $peminjaman->fill($data)->save();
            $peminjaman->detail()->delete();
            foreach (array_unique($asetIds) as $asetId) {
                $peminjaman->detail()->create(['aset_id' => (int) $asetId]);
            }

            return $peminjaman->refresh();
        });
    }

    public function hapus(Peminjaman $peminjaman): void
    {
        DB::transaction(function () use ($peminjaman) {
            $peminjaman = $this->kunci($peminjaman);
            $this->pastikanDiajukan($peminjaman, 'dihapus');
            $peminjaman->delete();
        });
    }

    /** Diajukan → Disetujui. Bentrok tanggal diperiksa ulang. */
    public function tolak(Peminjaman $peminjaman, string $alasan, User $oleh): Peminjaman
    {
        return DB::transaction(function () use ($peminjaman, $alasan, $oleh) {
            $peminjaman = $this->kunci($peminjaman);

            return $peminjaman->transisiKe(StatusPeminjaman::Ditolak, [
                'ditolak_at' => now(),
                'ditolak_oleh' => $oleh->id,
                'alasan_penolakan' => $alasan,
            ]);
        });
    }

    /** Diajukan → Dipinjam: ketersediaan diperiksa ulang, aset diserahkan; status aset menjadi Dipinjam. */
    public function serahkan(Peminjaman $peminjaman, User $oleh): Peminjaman
    {
        return DB::transaction(function () use ($peminjaman, $oleh) {
            $peminjaman = $this->kunci($peminjaman);
            $this->periksaUlang($peminjaman);

            $peminjaman->transisiKe(StatusPeminjaman::Dipinjam, [
                'diserahkan_at' => now(),
                'diserahkan_oleh' => $oleh->id,
            ]);

            foreach ($peminjaman->detail()->get() as $detail) {
                /** @var Aset $aset */
                $aset = Aset::query()->whereKey($detail->aset_id)->lockForUpdate()->firstOrFail();

                if ($aset->status !== StatusAset::Tersedia) {
                    throw new AturanBisnisException(
                        "Aset {$aset->kode} saat ini berstatus \"{$aset->status->label()}\" sehingga belum dapat diserahkan. "
                        .'Selesaikan dulu transaksi aset tersebut, atau ubah daftar aset pada peminjaman ini.'
                    );
                }

                $detail->forceFill(['kondisi_saat_pinjam' => $aset->kondisi])->save();
                $aset->transisiKe(StatusAset::Dipinjam);
            }

            return $peminjaman;
        });
    }

    /**
     * Dipinjam → Sudah dikembalikan. Kondisi kembali dicatat per aset;
     * aset berkondisi rusak berat menjadi status Rusak berat, lainnya Tersedia.
     *
     * @param  array<int, string>  $kondisiKembali  peminjaman_detail.id => nilai KondisiAset
     */
    public function kembalikan(Peminjaman $peminjaman, array $kondisiKembali, ?string $catatan, User $oleh): Peminjaman
    {
        return DB::transaction(function () use ($peminjaman, $kondisiKembali, $catatan, $oleh) {
            $peminjaman = $this->kunci($peminjaman);

            $peminjaman->transisiKe(StatusPeminjaman::SudahDikembalikan, [
                'dikembalikan_at' => now(),
                'diterima_kembali_oleh' => $oleh->id,
                'catatan_pengembalian' => $catatan,
            ]);

            foreach ($peminjaman->detail()->get() as $detail) {
                $kondisi = KondisiAset::tryFrom((string) ($kondisiKembali[$detail->id] ?? ''))
                    ?? $detail->kondisi_saat_pinjam
                    ?? KondisiAset::Baik;

                $detail->forceFill(['kondisi_saat_kembali' => $kondisi])->save();

                /** @var Aset $aset */
                $aset = Aset::query()->whereKey($detail->aset_id)->lockForUpdate()->firstOrFail();
                $aset->kondisi = $kondisi;
                $aset->save();

                if ($aset->status === StatusAset::Dipinjam) {
                    $aset->transisiKe($kondisi === KondisiAset::RusakBerat ? StatusAset::RusakBerat : StatusAset::Tersedia);
                }
            }

            return $peminjaman;
        });
    }

    /* ------------------------------------------------------------------ */

    private function kunci(Peminjaman $peminjaman): Peminjaman
    {
        return Peminjaman::query()->whereKey($peminjaman->getKey())->lockForUpdate()->firstOrFail();
    }

    private function periksaUlang(Peminjaman $peminjaman): void
    {
        $this->periksa(
            $peminjaman->peminjam_id,
            $peminjaman->penanggung_jawab_id,
            $peminjaman->tanggal_pinjam->toDateString(),
            $peminjaman->tanggal_jatuh_tempo->toDateString(),
            $peminjaman->detail()->pluck('aset_id')->all(),
            $peminjaman->id,
            true,
        );
    }

    private function pastikanDiajukan(Peminjaman $peminjaman, string $aksi): void
    {
        if ($peminjaman->status !== StatusPeminjaman::Diajukan) {
            throw new AturanBisnisException(
                "Peminjaman {$peminjaman->nomor} berstatus \"{$peminjaman->status->label()}\" sehingga tidak dapat {$aksi}. "
                ."Hanya peminjaman berstatus Diajukan yang dapat {$aksi}."
            );
        }
    }

    /** @return array<string, mixed> */
    private function normalisasi(array $data): array
    {
        $peminjam = Peminjam::query()->find($data['peminjam_id']);

        return [
            'peminjam_id' => (int) $data['peminjam_id'],
            // Penanggung jawab hanya relevan untuk siswa.
            'penanggung_jawab_id' => $peminjam?->jenis === JenisPeminjam::Siswa && ! empty($data['penanggung_jawab_id'])
                ? (int) $data['penanggung_jawab_id'] : null,
            'keperluan' => $data['keperluan'],
            'tanggal_pengajuan' => $data['tanggal_pengajuan'] ?? now()->toDateString(),
            'tanggal_pinjam' => $data['tanggal_pinjam'],
            'tanggal_jatuh_tempo' => $data['tanggal_jatuh_tempo'],
        ];
    }
}
