<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Halaman riwayat perubahan status aset dan aduan. Data dari Api\HistoriController.
 */
class HistoriController extends Controller
{
    public function __invoke(): View
    {
        return view('history.index');
    }
}
