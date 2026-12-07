<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Dasar Form Request PASSETRA. Pesan kesalahan berbahasa Indonesia, tampil
 * di bawah isian yang salah, dan selalu memuat penyebab + cara memperbaikinya.
 * Turunan cukup mengisi rules(), attributes(), dan (bila perlu) messages().
 */
abstract class PermintaanForm extends FormRequest
{
    /** @return array<string, string> */
    public function messages(): array
    {
        return array_merge($this->pesanUmum(), $this->pesanKhusus());
    }

    /** @return array<string, string> */
    protected function pesanKhusus(): array
    {
        return [];
    }

    /** @return array<string, string> */
    private function pesanUmum(): array
    {
        return [
            'required' => ':Attribute wajib diisi. Isi :attribute terlebih dahulu.',
            'required_if' => ':Attribute wajib diisi untuk pilihan ini. Isi :attribute.',
            'required_with' => ':Attribute wajib diisi bila isian terkait terisi. Isi :attribute.',
            'string' => ':Attribute harus berupa teks. Periksa kembali isiannya.',
            'max.string' => ':Attribute terlalu panjang (maksimal :max karakter). Persingkat isiannya.',
            'max.numeric' => ':Attribute terlalu besar (maksimal :max). Periksa kembali nilainya.',
            'max.file' => 'Ukuran :attribute melebihi :max KB. Gunakan berkas yang lebih kecil.',
            'min.numeric' => ':Attribute tidak boleh kurang dari :min. Isi nilai :min atau lebih.',
            'min.array' => 'Pilih minimal :min :attribute.',
            'integer' => ':Attribute harus bilangan bulat tanpa koma. Contoh: 60.',
            'numeric' => ':Attribute harus berupa angka tanpa titik pemisah ribuan. Contoh: 1500000.',
            'decimal' => ':Attribute maksimal 2 angka di belakang koma. Contoh: 1500000.50.',
            'date' => ':Attribute bukan tanggal yang sah. Pilih tanggal dari kalender.',
            'date_format' => ':Attribute harus berformat :format. Perbaiki isiannya.',
            'before_or_equal' => ':Attribute tidak boleh sesudah :date. Pilih tanggal yang lebih awal.',
            'after_or_equal' => ':Attribute tidak boleh sebelum :date. Pilih tanggal yang sama atau sesudahnya.',
            'exists' => ':Attribute yang dipilih tidak ditemukan. Muat ulang halaman lalu pilih kembali.',
            'unique' => ':Attribute ":input" sudah dipakai. Gunakan :attribute lain.',
            'in' => ':Attribute tidak dikenali. Pilih salah satu dari daftar.',
            'enum' => ':Attribute tidak dikenali. Pilih salah satu dari daftar.',
            'boolean' => ':Attribute tidak sah. Pilih ya atau tidak.',
            'array' => ':Attribute tidak sah. Muat ulang halaman lalu isi kembali.',
            'distinct' => ':Attribute dipilih lebih dari sekali. Hapus baris yang dobel.',
            'lte.numeric' => ':Attribute tidak boleh lebih besar dari :value. Perkecil nilainya.',
            'gt.numeric' => ':Attribute harus lebih dari :value. Perbesar nilainya.',
            'regex' => 'Format :attribute tidak sesuai. Periksa contoh pada petunjuk isian.',
            'file' => ':Attribute gagal diunggah. Pilih berkas lalu unggah ulang.',
            'mimes' => ':Attribute harus berupa berkas :values. Simpan ulang berkas dalam format tersebut.',
            'confirmed' => 'Konfirmasi :attribute tidak sama. Ketik ulang :attribute yang sama di kedua isian.',
            'different' => ':Attribute harus berbeda dari :other. Gunakan nilai lain.',
            'current_password' => 'Kata sandi saat ini salah. Ketik ulang kata sandi yang sedang dipakai.',
        ];
    }
}
