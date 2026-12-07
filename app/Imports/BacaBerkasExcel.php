<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Pembaca generik: baris pertama berkas = judul kolom (diubah ke snake_case),
 * rumus Excel dihitung nilainya. Dipakai dengan Excel::toCollection().
 */
class BacaBerkasExcel implements WithCalculatedFormulas, WithHeadingRow {}
