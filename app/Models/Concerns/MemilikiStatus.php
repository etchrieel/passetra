<?php

namespace App\Models\Concerns;

use App\Enums\Concerns\StatusDenganTransisi;
use App\Exceptions\TransisiStatusTidakSah;

/**
 * State machine untuk model bertatus.
 *
 * - Status awal diisi otomatis dari Enum::awal() saat model dibuat.
 * - Perubahan status SETELAH model tersimpan hanya boleh lewat transisiKe();
 *   mengubah kolom status secara langsung (mis. dari controller) akan
 *   melempar TransisiStatusTidakSah.
 *
 * Model pemakai wajib meng-cast kolom 'status' ke enum yang
 * mengimplementasikan StatusDenganTransisi, dan boleh mendeklarasikan
 * properti `protected string $namaDataStatus` untuk pesan kesalahan.
 */
trait MemilikiStatus
{
    private bool $sedangTransisiStatus = false;

    public static function bootMemilikiStatus(): void
    {
        static::creating(function (self $model) {
            if ($model->getAttribute('status') === null) {
                $kelasEnum = $model->getCasts()['status'];
                $model->setAttribute('status', $kelasEnum::awal());
            }
        });

        static::updating(function (self $model) {
            if ($model->isDirty('status') && ! $model->sedangTransisiStatus) {
                throw TransisiStatusTidakSah::ubahLangsung(class_basename($model));
            }
        });
    }

    /**
     * Ubah status melalui validasi state machine lalu simpan.
     *
     * @param  array<string, mixed>  $atribut  atribut lain yang ikut disimpan (mis. disetujui_at)
     *
     * @throws TransisiStatusTidakSah
     */
    public function transisiKe(StatusDenganTransisi $tujuan, array $atribut = []): static
    {
        /** @var StatusDenganTransisi $asal */
        $asal = $this->status;

        if (! $asal->bolehMenjadi($tujuan)) {
            throw TransisiStatusTidakSah::dari($this->labelDataStatus(), $asal, $tujuan);
        }

        $this->forceFill($atribut);
        $this->setAttribute('status', $tujuan);

        $this->sedangTransisiStatus = true;
        try {
            $this->save();
        } finally {
            $this->sedangTransisiStatus = false;
        }

        return $this;
    }

    public function bolehMenjadi(StatusDenganTransisi $tujuan): bool
    {
        return $this->status->bolehMenjadi($tujuan);
    }

    /** Contoh: "Pengadaan PGD/2026/11/0001" — dipakai di pesan kesalahan transisi. */
    protected function labelDataStatus(): string
    {
        $nomor = $this->getAttribute('nomor') ?? $this->getAttribute('kode');
        $nama = property_exists($this, 'namaDataStatus') ? $this->namaDataStatus : class_basename($this);

        return trim($nama.' '.($nomor ?? ''));
    }
}
