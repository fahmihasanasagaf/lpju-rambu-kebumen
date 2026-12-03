<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\AmbilTitikRequest;
use App\Models\Desa;
use App\Models\KategoriAset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman "Ambil titik": petugas di lapangan memilih desa, lalu menyimpan lokasi GPS HP-nya
 * ke aset yang belum punya titik dengan satu tekan per aset.
 */
class AmbilTitikController extends Controller
{
    public function create(Request $request): View
    {
        $jenis = isset(config('aset.jenis')[$request->query('jenis')]) ? $request->query('jenis') : 'lpju';
        $model = config('aset.jenis')[$jenis];

        $belumAda = $model::whereNull('latitude')->selectRaw('desa_id, count(*) as jumlah')->groupBy('desa_id')->pluck('jumlah', 'desa_id');
        $desaOptions = Desa::with('kecamatan')->whereIn('id', $belumAda->keys())->get()
            ->map(fn (Desa $desa): array => [
                'value' => (string) $desa->id,
                'label' => "{$desa->desa}, {$desa->kecamatan?->kecamatan} ({$belumAda[$desa->id]})",
            ])
            ->sortBy('label')
            ->values();

        $desaId = $request->integer('desa_id');
        $kolomKategori = KategoriAset::KOLOM[$jenis];
        $aset = $desaId && $belumAda->has($desaId)
            ? $model::whereNull('latitude')->where('desa_id', $desaId)->orderBy('alamat')->orderBy('id')->get(['id', 'qr_code', 'alamat', $kolomKategori])
                ->map(fn ($item): array => ['id' => $item->id, 'kode' => $item->qr_code, 'alamat' => $item->alamat, 'kategori' => $item->{$kolomKategori}])
            : collect();

        return view('assets.ambil-titik', [
            'jenis' => $jenis,
            'desaId' => $desaId && $belumAda->has($desaId) ? (string) $desaId : '',
            'desaOptions' => $desaOptions,
            'aset' => $aset,
        ]);
    }

    public function update(AmbilTitikRequest $request, string $jenis, int $id): JsonResponse
    {
        $model = config('aset.jenis')[$jenis] ?? abort(404);
        $asset = $model::findOrFail($id);
        $asset->update($request->validated());

        return response()->json(['message' => "Titik {$asset->qr_code} tersimpan."]);
    }
}
