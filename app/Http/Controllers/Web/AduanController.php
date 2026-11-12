<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAduanRequest;
use App\Http\Requests\UpdateAduanStatusRequest;
use App\Models\Aduan;
use App\Services\AduanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman aduan: form kirim dan cek status untuk warga, daftar dan detail untuk petugas (login sesi),
 * beserta data dan simpan untuk halaman-halaman itu. Logikanya ada di AduanService.
 */
class AduanController extends Controller
{
    public function __construct(private AduanService $aduan) {}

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

    /**
     * Kiriman warga dari form /aduan. Balasan hanya nomor aduan, cukup untuk bukti laporan.
     */
    public function store(StoreAduanRequest $request): JsonResponse
    {
        $aduan = $this->aduan->submit($request->validated(), $request->file('foto'));
        $kode = AduanService::code($aduan);

        return response()->json(['id' => $aduan->id, 'kode' => $kode, 'message' => "Aduan {$kode} berhasil dikirim."], 201);
    }

    public function status(string $kode): JsonResponse
    {
        return response()->json($this->aduan->publicStatus($kode));
    }

    public function list(Request $request): JsonResponse
    {
        $filters = $request->only(['status_aduan', 'jenis_aset', 'aset_id', 'terbuka', 'from', 'to', 'search']);

        return response()->json($this->aduan->paginate($filters, $request->integer('per_page', 15)));
    }

    public function detail(string $id): JsonResponse
    {
        return response()->json($this->aduan->find($id));
    }

    public function updateStatus(UpdateAduanStatusRequest $request, string $id): JsonResponse
    {
        $aduan = $this->aduan->changeStatus(Aduan::findOrFail($id), $request->validated('status_aduan'), $request->validated('keterangan'), $request->user(), $request->validated('penanggung_jawab_id'));

        return response()->json($aduan);
    }
}
