<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Halaman inventaris LPJU: daftar, tambah, detail, dan edit.
 * Data dan proses simpan ditangani Api\LpjuController.
 */
class LpjuController extends Controller
{
    public function index(): View
    {
        return view('assets.lpju.index');
    }

    public function create(): View
    {
        return view('assets.lpju.create');
    }

    public function show(string $id): View
    {
        return view('assets.lpju.show', ['id' => $id]);
    }

    public function edit(string $id): View
    {
        return view('assets.lpju.edit', ['id' => $id]);
    }
}
