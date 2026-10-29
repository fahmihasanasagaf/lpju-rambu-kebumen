<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Halaman peta aset internal. Data dari Api\AssetMapController.
 */
class AssetMapController extends Controller
{
    public function __invoke(): View
    {
        return view('assets.map');
    }
}
