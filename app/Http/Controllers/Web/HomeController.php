<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Halaman pembuka publik: peta sebaran aset dan ringkasan kondisi. Data dari Api\AssetMapController.
 */
class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('welcome');
    }
}
