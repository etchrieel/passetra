<?php

namespace App\Enums\Concerns;

/**
 * Kontrak untuk enum status yang dijalankan sebagai state machine.
 * Transisi yang sah didefinisikan oleh masing-masing enum melalui transisi().
 */
interface StatusDenganTransisi
{
    /** @return array<int, static> daftar status tujuan yang sah dari status ini */
    public function transisi(): array;

    public function bolehMenjadi(self $tujuan): bool;

    public function adalahAkhir(): bool;

    public static function awal(): static;

    public function label(): string;
}
