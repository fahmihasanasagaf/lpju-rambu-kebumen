<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Halaman inventaris LPJU: daftar, tambah, detail, dan edit.
 * View yang sama dipakai APIL (lihat ApilController) dengan $jenis yang berbeda.
 * Data dan proses simpan ditangani Api\LpjuController.
 */
class LpjuController extends Controller
{
    /** @var array{key: string, label: string, nama: string} */
    protected array $jenis = ['key' => 'lpju', 'label' => 'LPJU', 'nama' => 'lampu penerangan jalan umum'];

    public function index(): View
    {
        return view('assets.lpju.index', ['jenis' => $this->jenis]);
    }

    public function create(): View
    {
        return view('assets.lpju.create', ['jenis' => $this->jenis]);
    }

    public function show(string $id): View
    {
        return view('assets.lpju.show', ['id' => $id, 'jenis' => $this->jenis]);
    }

    public function edit(string $id): View
    {
        return view('assets.lpju.edit', ['id' => $id, 'jenis' => $this->jenis]);
    }
}
