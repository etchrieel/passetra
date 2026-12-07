<?php

namespace App\Enums\Concerns;

/**
 * Implementasi umum state machine untuk enum status.
 * Enum pemakai wajib mendefinisikan transisi() dan awal().
 */
trait PunyaTransisi
{
    public function bolehMenjadi(StatusDenganTransisi $tujuan): bool
    {
        return in_array($tujuan, $this->transisi(), true);
    }

    public function adalahAkhir(): bool
    {
        return $this->transisi() === [];
    }

    /** @return array<int, string> label status tujuan yang sah, untuk pesan kesalahan */
    public function labelTransisi(): array
    {
        return array_map(fn ($status) => $status->label(), $this->transisi());
    }
}
