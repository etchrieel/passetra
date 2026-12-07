<?php

namespace App\Models\Concerns;

use App\Models\LogAktivitas;

/**
 * Mencatat penambahan, perubahan, dan penghapusan data ke log_aktivitas
 * (audit trail) beserta nilai sebelum dan sesudah.
 */
trait MencatatAktivitas
{
    /** @var array<int, string> kolom yang tidak pernah dicatat */
    protected static array $kolomTidakDicatat = ['updated_at', 'created_at', 'password', 'remember_token'];

    public static function bootMencatatAktivitas(): void
    {
        static::created(function (self $model) {
            LogAktivitas::catat(
                'tambah',
                $model,
                'Menambah '.$model->labelLog(),
                null,
                $model->saringKolomLog($model->getAttributes())
            );
        });

        static::updated(function (self $model) {
            $baru = $model->saringKolomLog($model->getChanges());
            if ($baru === []) {
                return;
            }

            $lama = [];
            foreach (array_keys($baru) as $kolom) {
                $lama[$kolom] = $model->getRawOriginal($kolom);
            }

            $aksi = array_key_exists('status', $baru) ? 'ubah_status' : 'ubah';

            LogAktivitas::catat($aksi, $model, 'Mengubah '.$model->labelLog(), $lama, $baru);
        });

        static::deleted(function (self $model) {
            LogAktivitas::catat(
                'hapus',
                $model,
                'Menghapus '.$model->labelLog(),
                $model->saringKolomLog($model->getRawOriginal()),
                null
            );
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function saringKolomLog(array $data): array
    {
        return array_diff_key($data, array_flip(static::$kolomTidakDicatat));
    }

    protected function labelLog(): string
    {
        $penanda = $this->getAttribute('nomor')
            ?? $this->getAttribute('kode')
            ?? $this->getAttribute('nama')
            ?? '#'.$this->getKey();

        return class_basename($this).' '.$penanda;
    }
}
