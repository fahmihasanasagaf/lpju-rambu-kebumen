<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Halaman login petugas (dibuka lewat /login). Proses login ditangani Api\AuthController.
 */
class AuthController extends Controller
{
    public function __invoke(): View
    {
        return view('auth.login');
    }
}
