<?php

namespace App\Http\Controllers\Web;

/**
 * Halaman inventaris APIL: memakai view LPJU dengan label APIL karena kolomnya sama.
 * Data dan proses simpan ditangani Api\ApilController.
 */
class ApilController extends LpjuController
{
    protected array $jenis = ['key' => 'apil', 'label' => 'APIL', 'nama' => 'lampu lalu lintas simpang tiga warna'];
}
