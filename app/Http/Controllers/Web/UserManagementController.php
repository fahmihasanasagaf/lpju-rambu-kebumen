<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Halaman kelola pengguna, khusus admin. Data dan proses simpan ditangani Api\UserManagementController.
 */
class UserManagementController extends Controller
{
    public function index(): View
    {
        return view('users.index');
    }

    public function create(): View
    {
        return view('users.create');
    }
}
