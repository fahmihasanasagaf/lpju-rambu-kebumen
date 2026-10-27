<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AssetPublicResource;
use App\Models\Lpju;
use App\Models\Rambu;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PublicAssetController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(['lpju', 'rambu'])],
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $perPage = min(max($request->integer('per_page', 200), 1), 500);
        $model = $validated['type'] === 'lpju' ? Lpju::class : Rambu::class;
        $query = $model::with(['desa.kecamatan'])->withCount(['aduanTerbuka', 'aduanBaru'])->orderBy('id');

        if (! empty($validated['search'])) {
            $search = trim($validated['search']);
            $query->where(function (Builder $builder) use ($search, $validated): void {
                $builder->where('qr_code', 'like', "%{$search}%")
                    ->orWhere('alamat', 'like', "%{$search}%");

                if ($validated['type'] === 'rambu') {
                    $builder->orWhere('jenis_rambu', 'like', "%{$search}%");
                }

                $builder->orWhereHas('desa.kecamatan', fn (Builder $kecamatan) => $kecamatan->where('kecamatan', 'like', "%{$search}%"));
            });
        }

        $assets = $query->paginate($perPage)->through(
            fn ($asset): array => (new AssetPublicResource($asset))->resolve()
        );

        return response()->json($assets);
    }

    public function show(string $type, string $id): JsonResponse
    {
        abort_unless(in_array($type, ['lpju', 'rambu'], true), 404);
        $model = $type === 'lpju' ? Lpju::class : Rambu::class;
        $asset = $model::with(['desa.kecamatan'])->withCount(['aduanTerbuka', 'aduanBaru'])->findOrFail($id);

        return response()->json((new AssetPublicResource($asset))->resolve());
    }
}
