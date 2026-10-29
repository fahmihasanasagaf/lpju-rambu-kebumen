<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Dashboard admin dan operator. Data dari Api\AdminOverviewController, Api\WorkOverviewController, dan Api\AssetMapController.
 */
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboard.index');
    }
}
