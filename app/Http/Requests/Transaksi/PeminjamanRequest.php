<?php

namespace App\Http\Requests\Transaksi;

use App\Http\Requests\PermintaanForm;
use App\Models\Peminjaman;
use App\Services\PeminjamanService;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

/**
 * Formulir peminjaman bertabel baris aset. Aturan lama pinjam, penanggung
 * jawab, dan bentrok tanggal diperiksa oleh PeminjamanService::periksa()
 * (dipakai ulang di service dengan penguncian baris).
 */
class PeminjamanRequest extends PermintaanForm
{
    public function authorize(): bool
    {
        $peminjaman = $this->route('peminjaman');

        return $peminjaman ? $this->user()->can('update', $peminjaman) : $this->user()->can('create', Peminjaman::class);
    }

    public function rules(): array
    {
        $lama = $this->route('peminjaman');
        // Tanggal pinjam tidak boleh sebelum hari ini. Saat mengubah pengajuan lama,
        // tanggal yang tidak diganti tetap diterima walau sudah lewat.
        $tanggalTetap = $lama?->tanggal_pinjam && $lama->tanggal_pinjam->toDateString() === (string) $this->input('tanggal_pinjam');

        return [
            'peminjam_id' => ['required', 'integer', Rule::exists('peminjam', 'id')->where('aktif', true)],
            'penanggung_jawab_id' => ['nullable', 'integer', Rule::exists('peminjam', 'id')],
            'keperluan' => ['required', 'string', 'max:2000'],
            'tanggal_pengajuan' => ['nullable', 'date', 'before_or_equal:today'],
            'tanggal_pinjam' => array_merge(['required', 'date'], $tanggalTetap ? [] : ['after_or_equal:today']),
            'tanggal_jatuh_tempo' => ['required', 'date'],
            'aset_ids' => ['required', 'array', 'min:1', 'max:50'],
            'aset_ids.*' => ['integer', 'distinct', Rule::exists('aset', 'id')],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                try {
                    app(PeminjamanService::class)->periksa(
                        (int) $this->input('peminjam_id'),
                        $this->filled('penanggung_jawab_id') ? (int) $this->input('penanggung_jawab_id') : null,
                        (string) $this->input('tanggal_pinjam'),
                        (string) $this->input('tanggal_jatuh_tempo'),
                        (array) $this->input('aset_ids', []),
                        $this->route('peminjaman')?->id,
                    );
                } catch (ValidationException $e) {
                    foreach ($e->errors() as $isian => $pesan) {
                        foreach ($pesan as $p) {
                            $validator->errors()->add($isian, $p);
                        }
                    }
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'peminjam_id' => 'peminjam',
            'penanggung_jawab_id' => 'guru penanggung jawab',
            'tanggal_pengajuan' => 'tanggal pengajuan',
            'tanggal_pinjam' => 'tanggal pinjam',
            'tanggal_jatuh_tempo' => 'tanggal jatuh tempo',
            'aset_ids' => 'aset yang dipinjam',
            'aset_ids.*' => 'aset baris :position',
        ];
    }

    protected function pesanKhusus(): array
    {
        return [
            'tanggal_pinjam.after_or_equal' => 'Tanggal pinjam tidak boleh sebelum tanggal hari ini ('.now()->format('d-m-Y').'). Pilih hari ini atau tanggal sesudahnya.',
            'aset_ids.required' => 'Belum ada aset yang dipilih. Tambahkan minimal satu aset ke daftar peminjaman.',
            'aset_ids.min' => 'Belum ada aset yang dipilih. Tambahkan minimal satu aset ke daftar peminjaman.',
        ];
    }
}
