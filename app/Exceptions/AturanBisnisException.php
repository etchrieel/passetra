<?php

namespace App\Exceptions;

use DomainException;

/**
 * Pelanggaran aturan bisnis yang pesannya aman dan berguna untuk pengguna:
 * selalu memuat penyebab dan cara memperbaikinya. Bila $isian diisi, pesan
 * ditampilkan di bawah isian formulir tersebut; bila tidak, di bagian umum.
 */
class AturanBisnisException extends DomainException
{
    public function __construct(string $pesan, public readonly ?string $isian = null)
    {
        parent::__construct($pesan);
    }
}
