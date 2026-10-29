<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Halaman aduan: form dan cek status untuk warga, daftar dan detail untuk petugas.
 * Data dan proses simpan ditangani Api\AduanController dan Api\ComplaintStatusController.
 */
class AduanController extends Controller
{
    public function create(): View
    {
        return view('complaints.create');
    }

    public function track(): View
    {
        return view('complaints.track');
    }

    public function index(): View
    {
        return view('complaints.index');
    }

    public function show(string $id): View
    {
        return view('complaints.show', ['id' => $id]);
    }
}
