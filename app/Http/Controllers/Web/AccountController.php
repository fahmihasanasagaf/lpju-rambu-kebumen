<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Halaman ganti kata sandi untuk admin dan operator. Proses simpan ditangani Api\PasswordController.
 */
class AccountController extends Controller
{
    public function __invoke(): View
    {
        return view('account.password');
    }
}
