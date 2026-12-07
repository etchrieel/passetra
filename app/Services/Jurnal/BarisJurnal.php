<?php

namespace App\Services\Jurnal;

use App\Models\Akun;
use InvalidArgumentException;

/**
 * Satu baris jurnal yang akan dibentuk. Nilai disimpan dalam sen (integer).
 * $akunId boleh null hanya bila $akunDibutuhkan diisi (jurnal akan menjadi Draf).
 */
final class BarisJurnal
{
    private function __construct(
        public readonly ?int $akunId,
        public readonly int $debitSen,
        public readonly int $kreditSen,
        public readonly string $akunDibutuhkan,
        public readonly ?string $keterangan,
    ) {
        if ($debitSen < 0 || $kreditSen < 0) {
            throw new InvalidArgumentException('Nilai debit/kredit jurnal tidak boleh negatif.');
        }
    }

    /**
     * @param  Akun|int|null  $akun  akun yang dipakai; null bila belum diatur
     * @param  string  $akunDibutuhkan  penjelasan akun yang harus diatur bila $akun null
     */
    public static function debit(Akun|int|null $akun, int $sen, string $akunDibutuhkan, ?string $keterangan = null): self
    {
        return new self(self::id($akun), $sen, 0, $akunDibutuhkan, $keterangan);
    }

    public static function kredit(Akun|int|null $akun, int $sen, string $akunDibutuhkan, ?string $keterangan = null): self
    {
        return new self(self::id($akun), 0, $sen, $akunDibutuhkan, $keterangan);
    }

    public function akunLengkap(): bool
    {
        return $this->akunId !== null;
    }

    private static function id(Akun|int|null $akun): ?int
    {
        return $akun instanceof Akun ? $akun->id : $akun;
    }
}
