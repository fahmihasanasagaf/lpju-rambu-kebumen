<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Halaman laporan pemasangan dan perbaikan per kecamatan. Data dari Api\ReportController.
 */
class ReportController extends Controller
{
    public function __invoke(): View
    {
        return view('reports.index');
    }
}
