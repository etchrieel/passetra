<?php

/*
|--------------------------------------------------------------------------
| Pesan validasi bahasa Indonesia (APP_LOCALE=id)
|--------------------------------------------------------------------------
|
| Dipakai oleh semua validasi: FormRequest (PermintaanForm), Validator::make
| di layanan impor, dan ValidationException. Setiap pesan menyebut nama kolom
| (:attribute, diambil dari attributes() tiap FormRequest) dan nilai batasnya,
| lalu cara memperbaikinya. Pesan khusus per isian ada di pesanKhusus().
|
*/

return [

    'accepted' => ':Attribute harus disetujui.',
    'accepted_if' => ':Attribute harus disetujui bila :other bernilai :value.',
    'active_url' => ':Attribute bukan URL yang sah.',
    'after' => ':Attribute harus sesudah :date. Pilih tanggal yang lebih akhir.',
    'after_or_equal' => ':Attribute tidak boleh sebelum :date. Pilih tanggal yang sama atau sesudahnya.',
    'alpha' => ':Attribute hanya boleh berisi huruf.',
    'alpha_dash' => ':Attribute hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
    'alpha_num' => ':Attribute hanya boleh berisi huruf dan angka.',
    'array' => ':Attribute tidak sah. Muat ulang halaman lalu isi kembali.',
    'ascii' => ':Attribute hanya boleh berisi huruf, angka, dan simbol standar.',
    'before' => ':Attribute harus sebelum :date. Pilih tanggal yang lebih awal.',
    'before_or_equal' => ':Attribute tidak boleh melewati :date. Pilih tanggal yang lebih awal.',
    'between' => [
        'array' => ':Attribute harus berisi :min sampai :max item.',
        'file' => 'Ukuran :attribute harus :min sampai :max KB.',
        'numeric' => ':Attribute harus bernilai :min sampai :max.',
        'string' => ':Attribute harus :min sampai :max karakter.',
    ],
    'boolean' => ':Attribute tidak sah. Pilih ya atau tidak.',
    'confirmed' => 'Konfirmasi :attribute tidak sama. Ketik ulang :attribute yang sama di kedua isian.',
    'current_password' => 'Kata sandi saat ini salah. Ketik ulang kata sandi yang sedang dipakai.',
    'date' => ':Attribute bukan tanggal yang sah. Pilih tanggal dari kalender.',
    'date_equals' => ':Attribute harus sama dengan :date.',
    'date_format' => ':Attribute harus berformat :format. Perbaiki isiannya.',
    'decimal' => ':Attribute maksimal :decimal angka di belakang koma. Contoh: 1500000.50.',
    'declined' => ':Attribute harus ditolak.',
    'different' => ':Attribute harus berbeda dari :other. Gunakan nilai lain.',
    'digits' => ':Attribute harus :digits digit angka.',
    'digits_between' => ':Attribute harus :min sampai :max digit angka.',
    'distinct' => ':Attribute dipilih lebih dari sekali. Hapus baris yang dobel.',
    'email' => ':Attribute harus berupa alamat email yang sah. Contoh: nama@sekolah.sch.id.',
    'ends_with' => ':Attribute harus diakhiri salah satu dari: :values.',
    'enum' => ':Attribute tidak dikenali. Pilih salah satu dari daftar.',
    'exists' => ':Attribute yang dipilih tidak ditemukan. Muat ulang halaman lalu pilih kembali.',
    'file' => ':Attribute gagal diunggah. Pilih berkas lalu unggah ulang.',
    'filled' => ':Attribute wajib diisi. Isi :attribute terlebih dahulu.',
    'gt' => [
        'array' => ':Attribute harus berisi lebih dari :value item.',
        'file' => 'Ukuran :attribute harus lebih dari :value KB.',
        'numeric' => ':Attribute harus lebih dari :value. Perbesar nilainya.',
        'string' => ':Attribute harus lebih dari :value karakter.',
    ],
    'gte' => [
        'array' => ':Attribute harus berisi minimal :value item.',
        'file' => 'Ukuran :attribute minimal :value KB.',
        'numeric' => ':Attribute minimal :value. Perbesar nilainya.',
        'string' => ':Attribute minimal :value karakter.',
    ],
    'image' => ':Attribute harus berupa gambar.',
    'in' => ':Attribute tidak dikenali. Pilih salah satu dari daftar.',
    'in_array' => ':Attribute tidak ada di :other.',
    'integer' => ':Attribute harus bilangan bulat tanpa koma. Contoh: 60.',
    'ip' => ':Attribute harus alamat IP yang sah.',
    'json' => ':Attribute harus teks JSON yang sah.',
    'lowercase' => ':Attribute harus huruf kecil.',
    'lt' => [
        'array' => ':Attribute harus berisi kurang dari :value item.',
        'file' => 'Ukuran :attribute harus kurang dari :value KB.',
        'numeric' => ':Attribute harus kurang dari :value. Perkecil nilainya.',
        'string' => ':Attribute harus kurang dari :value karakter.',
    ],
    'lte' => [
        'array' => ':Attribute maksimal berisi :value item.',
        'file' => 'Ukuran :attribute maksimal :value KB.',
        'numeric' => ':Attribute tidak boleh lebih besar dari :value. Perkecil nilainya.',
        'string' => ':Attribute maksimal :value karakter.',
    ],
    'max' => [
        'array' => ':Attribute maksimal :max item. Kurangi jumlahnya.',
        'file' => 'Ukuran :attribute maksimal :max KB. Gunakan berkas yang lebih kecil.',
        'numeric' => ':Attribute maksimal :max. Perkecil nilainya.',
        'string' => ':Attribute maksimal :max karakter. Persingkat isiannya.',
    ],
    'max_digits' => ':Attribute maksimal :max digit.',
    'mimes' => ':Attribute harus berupa berkas :values. Simpan ulang berkas dalam format tersebut.',
    'mimetypes' => ':Attribute harus berupa berkas :values.',
    'min' => [
        'array' => ':Attribute minimal :min item. Tambahkan lagi.',
        'file' => 'Ukuran :attribute minimal :min KB.',
        'numeric' => ':Attribute minimal :min. Isi nilai :min atau lebih.',
        'string' => ':Attribute minimal :min karakter. Lengkapi isiannya.',
    ],
    'min_digits' => ':Attribute minimal :min digit.',
    'missing' => ':Attribute tidak boleh dikirim.',
    'multiple_of' => ':Attribute harus kelipatan :value.',
    'not_in' => ':Attribute yang dipilih tidak sah. Pilih nilai lain.',
    'not_regex' => 'Format :attribute tidak sah.',
    'numeric' => ':Attribute harus berupa angka tanpa titik pemisah ribuan. Contoh: 1500000.',
    'password' => [
        'letters' => ':Attribute harus memuat minimal satu huruf.',
        'mixed' => ':Attribute harus memuat huruf besar dan huruf kecil.',
        'numbers' => ':Attribute harus memuat minimal satu angka.',
        'symbols' => ':Attribute harus memuat minimal satu simbol.',
        'uncompromised' => ':Attribute ini pernah bocor di internet. Gunakan kata sandi lain.',
    ],
    'present' => ':Attribute wajib ada.',
    'prohibited' => ':Attribute tidak boleh diisi.',
    'regex' => 'Format :attribute tidak sesuai. Periksa contoh pada petunjuk isian.',
    'required' => ':Attribute wajib diisi. Isi :attribute terlebih dahulu.',
    'required_array_keys' => ':Attribute harus memuat: :values.',
    'required_if' => ':Attribute wajib diisi untuk pilihan ini. Isi :attribute terlebih dahulu.',
    'required_if_accepted' => ':Attribute wajib diisi bila :other dicentang.',
    'required_unless' => ':Attribute wajib diisi. Isi :attribute terlebih dahulu.',
    'required_with' => ':Attribute wajib diisi bila isian terkait terisi. Isi :attribute terlebih dahulu.',
    'required_with_all' => ':Attribute wajib diisi bila isian terkait terisi. Isi :attribute terlebih dahulu.',
    'required_without' => ':Attribute wajib diisi bila :values kosong. Isi :attribute terlebih dahulu.',
    'required_without_all' => ':Attribute wajib diisi bila :values kosong. Isi :attribute terlebih dahulu.',
    'same' => ':Attribute harus sama dengan :other.',
    'size' => [
        'array' => ':Attribute harus berisi :size item.',
        'file' => 'Ukuran :attribute harus :size KB.',
        'numeric' => ':Attribute harus bernilai :size.',
        'string' => ':Attribute harus :size karakter.',
    ],
    'starts_with' => ':Attribute harus diawali salah satu dari: :values.',
    'string' => ':Attribute harus berupa teks. Periksa kembali isiannya.',
    'timezone' => ':Attribute harus zona waktu yang sah.',
    'unique' => ':Attribute ":input" sudah dipakai. Gunakan :attribute lain.',
    'uploaded' => ':Attribute gagal diunggah. Coba unggah ulang.',
    'uppercase' => ':Attribute harus huruf besar.',
    'url' => ':Attribute harus berupa URL yang sah.',
    'ulid' => ':Attribute harus ULID yang sah.',
    'uuid' => ':Attribute harus UUID yang sah.',

    /*
    | Pesan khusus per isian ditulis di pesanKhusus() FormRequest terkait.
    */
    'custom' => [],

    /*
    | Nama kolom bawaan bila FormRequest tidak menyediakan attributes()
    | (mis. validasi impor Excel memakai nama kolom templat apa adanya).
    */
    'attributes' => [],

];
