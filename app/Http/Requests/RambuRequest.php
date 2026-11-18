<?php

namespace App\Http\Requests;

/**
 * Validasi rambu: aturan aset dengan kategori jenis rambu dari master data kategori aset.
 */
class RambuRequest extends AssetRequest
{
    protected string $jenis = 'rambu';
}
