<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AssetPublicResource;
use App\Models\Aduan;
use App\Models\AduanHistory;
use App\Models\Histori;
use App\Models\Lpju;
use App\Models\Rambu;
use App\Rules\Recaptcha;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AduanController extends Controller
{
    public function index(Request $request)
    {
        $query = Aduan::with(['aset', 'penindak'])->latest('tanggal_aduan')->latest('id');

        if ($request->filled('status_aduan')) {
            $query->where('status_aduan', (string) $request->input('status_aduan'));
        }
        if ($request->filled('jenis_aset')) {
            $query->where('aset_type', $request->jenis_aset === 'rambu' ? Rambu::class : Lpju::class);
        }
        if ($request->filled('aset_id')) {
            $query->where('aset_id', $request->integer('aset_id'));
        }
        if ($request->boolean('terbuka')) {
            $query->whereIn('status_aduan', Aduan::STATUS_TERBUKA);
        }
        if ($request->filled('from')) {
            $query->whereDate('tanggal_aduan', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('tanggal_aduan', '<=', $request->date('to'));
        }
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $term = '%'.$search.'%';
            // Kode aduan tampil sebagai ADUAN-000012, sedangkan yang tersimpan hanya id 12.
            $codeId = preg_match('/^aduan-0*(\d+)$/i', $search, $match) ? (int) $match[1] : null;
            $query->where(function ($builder) use ($term, $codeId) {
                $builder->where('id', 'like', $term)
                    ->orWhere('alamat_kejadian', 'like', $term)
                    ->orWhere('deskripsi', 'like', $term)
                    ->when($codeId, fn ($builder) => $builder->orWhere('id', $codeId));
            });
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        return response()->json($query->paginate($perPage));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'jenis_aset' => ['required', Rule::in(['lpju', 'rambu'])],
            'aset_id' => ['required', 'integer'],
            'kategori_aduan' => ['required', Rule::in(Aduan::KATEGORI)],
            'nama_pelapor' => ['required', 'string', 'max:255'],
            'kontak_pelapor' => ['nullable', 'string', 'max:255'],
            'alamat_kejadian' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'deskripsi' => ['required', 'string', 'max:5000'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            // Form publik tanpa login: captcha mencegah kiriman massal oleh bot.
            'captcha_token' => ['required', 'string', new Recaptcha($request->ip())],
        ], [
            'captcha_token.required' => 'Centang verifikasi captcha terlebih dahulu.',
            'foto.max' => 'Ukuran foto terlalu besar: maksimal 2 MB per file (JPG, PNG, atau WEBP).',
            'foto.uploaded' => 'Foto gagal diunggah. Pastikan ukuran file maksimal 2 MB dan format JPG, PNG, atau WEBP.',
        ]);

        $modelClass = $data['jenis_aset'] === 'lpju' ? Lpju::class : Rambu::class;
        $modelClass::findOrFail($data['aset_id']);
        $foto = null;

        try {
            if ($request->hasFile('foto')) {
                $foto = $request->file('foto')->store('foto/aduan', 'public');
            }
            $aduan = DB::transaction(fn () => Aduan::create([
                'aset_type' => $modelClass,
                'aset_id' => $data['aset_id'],
                'nama_pelapor' => $data['nama_pelapor'],
                'kontak_pelapor' => $data['kontak_pelapor'] ?? null,
                'kategori_aduan' => $data['kategori_aduan'],
                'deskripsi' => $data['deskripsi'],
                'alamat_kejadian' => $data['alamat_kejadian'],
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'foto' => $foto,
                'status_aduan' => 'baru',
                // Tanggal selalu dari server: pelapor publik tidak boleh memundurkan umur aduan.
                'tanggal_aduan' => now()->toDateString(),
            ]));
        } catch (\Throwable $exception) {
            if ($foto) {
                Storage::disk('public')->delete($foto);
            }
            throw $exception;
        }

        // Endpoint ini publik: aset dikirim dalam bentuk whitelist agar
        // field internal (petugas_id, sumber_dana_id) tidak ikut terbuka.
        $aset = $aduan->aset()->with('desa.kecamatan')->first();

        return response()->json([
            ...$aduan->toArray(),
            'aset' => $aset ? (new AssetPublicResource($aset))->resolve() : null,
        ], 201);
    }

    public function summary()
    {
        $total = Aduan::count();
        $selesai = Aduan::where('status_aduan', 'selesai')->count();

        return response()->json(['total' => $total, 'selesai' => $selesai, 'persentase_selesai' => $total ? (int) round(($selesai / $total) * 100) : 0]);
    }

    public function show(string $id)
    {
        return response()->json(Aduan::with(['aset', 'penindak', 'histories.pengubah'])->findOrFail($id));
    }

    public function update(Request $request, string $id)
    {
        $aduan = Aduan::findOrFail($id);
        $data = $request->validate([
            'status_aduan' => ['required', Rule::in(Aduan::STATUSES)],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ]);
        $statusLama = $aduan->status_aduan;
        if ($data['status_aduan'] !== $statusLama && ! in_array($data['status_aduan'], Aduan::TAHAPAN_BERIKUTNYA[$statusLama] ?? [], true)) {
            throw ValidationException::withMessages([
                'status_aduan' => ["Aduan berstatus {$statusLama} tidak dapat diubah menjadi {$data['status_aduan']}."],
            ]);
        }

        DB::transaction(function () use ($aduan, $data, $request, $statusLama) {
            $aduan->update(['status_aduan' => $data['status_aduan'], 'ditindak_oleh' => $request->user()->id]);
            if ($statusLama !== $aduan->status_aduan) {
                AduanHistory::create([
                    'aduan_id' => $aduan->id,
                    'status_lama' => $statusLama,
                    'status_baru' => $aduan->status_aduan,
                    'keterangan' => $data['keterangan'] ?? null,
                    'diubah_oleh' => $request->user()->id,
                ]);

                $this->syncAssetStatus($aduan, $data['keterangan'] ?? null, $request->user()->id);
            }
        });

        return response()->json($aduan->load(['aset', 'penindak', 'histories.pengubah']));
    }

    /**
     * Tahapan aduan menggerakkan status aset (dikonfirmasi: rusak, diproses: perbaikan,
     * selesai: baik) dan mencatatnya di histori aset. Ditolak/baru tidak mengubah aset.
     */
    private function syncAssetStatus(Aduan $aduan, ?string $keterangan, int $userId): void
    {
        $statusAset = $this->assetStatusFor($aduan);
        $aset = $aduan->aset;
        if (! $statusAset || ! $aset || $aset->status === $statusAset) {
            return;
        }

        $statusLama = $aset->status;
        $aset->update(['status' => $statusAset]);

        $kode = 'ADUAN-'.str_pad((string) $aduan->id, 6, '0', STR_PAD_LEFT);
        Histori::create([
            'aset_type' => $aduan->aset_type,
            'aset_id' => $aduan->aset_id,
            'status_lama' => $statusLama,
            'status_baru' => $statusAset,
            'keterangan' => $keterangan ? "Dari aduan {$kode}: {$keterangan}" : "Dari aduan {$kode}",
            'diubah_oleh' => $userId,
            'tanggal' => now(),
        ]);
    }

    /**
     * Satu aset bisa punya beberapa aduan aktif. Perbaikan yang sedang berjalan
     * didahulukan, lalu aduan terkonfirmasi; aset baru kembali baik saat aduan
     * selesai dan tidak ada lagi aduan lain yang dikonfirmasi atau diproses.
     */
    private function assetStatusFor(Aduan $aduan): ?string
    {
        if (! array_key_exists($aduan->status_aduan, Aduan::STATUS_ASET)) {
            return null;
        }

        $activeStatuses = Aduan::query()
            ->where('aset_type', $aduan->aset_type)
            ->where('aset_id', $aduan->aset_id)
            ->whereIn('status_aduan', ['dikonfirmasi', 'diproses'])
            ->pluck('status_aduan');

        return match (true) {
            $activeStatuses->contains('diproses') => Aduan::STATUS_ASET['diproses'],
            $activeStatuses->contains('dikonfirmasi') => Aduan::STATUS_ASET['dikonfirmasi'],
            default => Aduan::STATUS_ASET['selesai'],
        };
    }

    public function destroy(string $id)
    {
        $aduan = Aduan::findOrFail($id);
        if ($aduan->foto) {
            Storage::disk('public')->delete($aduan->foto);
        }
        $aduan->delete();

        return response()->json(['message' => 'Aduan berhasil dihapus']);
    }
}
