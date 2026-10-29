<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Halaman inventaris rambu: daftar, tambah, detail, dan edit.
 * Data dan proses simpan ditangani Api\RambuController.
 */
class RambuController extends Controller
{
    public function index(): View
    {
        return view('assets.rambu.index');
    }

    public function create(): View
    {
        return view('assets.rambu.create');
    }

    public function show(string $id): View
    {
        return view('assets.rambu.show', ['id' => $id]);
    }

    public function edit(string $id): View
    {
        return view('assets.rambu.edit', ['id' => $id]);
    }
}
