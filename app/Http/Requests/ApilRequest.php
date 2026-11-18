<?php

namespace App\Http\Requests;

/**
 * Validasi APIL: aturan aset dengan kategori jenis APIL dari master data kategori aset.
 */
class ApilRequest extends AssetRequest
{
    protected string $jenis = 'apil';
}
