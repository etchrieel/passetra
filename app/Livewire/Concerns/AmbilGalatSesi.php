<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\ViewErrorBag;

/**
 * Formulir Livewire PASSETRA dikirim sebagai POST biasa ke controller agar
 * validasi tetap satu sumber (Form Request). Setelah redirect kembali, pesan
 * kesalahan di sesi dimasukkan ke error bag komponen supaya @error tampil di
 * bawah isian yang salah; pesan hilang begitu isian itu diubah.
 */
trait AmbilGalatSesi
{
    protected function ambilGalatSesi(): void
    {
        $galat = session('errors');

        if ($galat instanceof ViewErrorBag) {
            $this->setErrorBag($galat->getBag('default'));
        }
    }

    public function updated(string $properti): void
    {
        $this->resetErrorBag($properti);
    }
}
