<?php

namespace App\Services;

use App\Models\Desa;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Nama jalan dari koordinat lewat layanan gratis Nominatim (OpenStreetMap), dan desa dari batas desa resmi (BatasDesaService).
 * Titik di luar batas itu memakai nama desa dari OpenStreetMap, yang di Kebumen sering kosong.
 *
 * Kebijakan Nominatim: maksimal 1 permintaan per detik untuk seluruh aplikasi dan wajib menyebut nama aplikasi.
 * Karena itu permintaan diantrekan satu per satu dan hasilnya disimpan 30 hari per kotak ±11 m.
 * Di desa, jalan kecil sering belum bernama di OpenStreetMap; hasilnya nama_jalan null dan petugas mengetik sendiri.
 */
class NamaJalanService
{
    public const URL = 'https://nominatim.openstreetmap.org/reverse';

    public function __construct(private BatasDesaService $batasDesa) {}

    /**
     * Merapikan nama ruas jalan yang diketik petugas: "jl. pemuda" atau "JLN PEMUDA" menjadi "Jalan Pemuda".
     * Tulisan yang sudah campur huruf besar-kecil (misalnya "Jalan HM Sarbini") dibiarkan, hanya awalannya yang dirapikan.
     */
    public static function rapikan(?string $nama): ?string
    {
        $nama = trim(preg_replace('/\s+/u', ' ', (string) $nama));
        if ($nama === '') {
            return null;
        }
        if ($nama === mb_strtolower($nama) || $nama === mb_strtoupper($nama)) {
            $nama = ucwords(mb_strtolower($nama), ' -.');
        }

        return trim(preg_replace('/^(?:jalan\b|jln\b\.?|jl\b\.?)\s*/i', 'Jalan ', $nama));
    }

    /**
     * @return array{nama_jalan: ?string, desa_id: ?int, desa: ?string}
     */
    public function cari(float $latitude, float $longitude): array
    {
        $key = sprintf('nama-jalan-batas:%.4f,%.4f', $latitude, $longitude);
        if (is_array($tersimpan = Cache::get($key))) {
            return $tersimpan;
        }

        $desa = $this->batasDesa->cari($latitude, $longitude);
        $address = $this->tanyaNominatim($latitude, $longitude);
        if ($address === null) {
            // Gagal (jaringan, antrean penuh, atau ditolak): jangan disimpan supaya bisa dicoba lagi.
            return ['nama_jalan' => null, 'desa_id' => $desa?->id, 'desa' => $desa?->desa];
        }

        $desa ??= $this->cocokkanDesa($address);
        $hasil = ['nama_jalan' => $address['road'] ?? null, 'desa_id' => $desa?->id, 'desa' => $desa?->desa];
        Cache::put($key, $hasil, now()->addDays(30));

        return $hasil;
    }

    /**
     * @return array<string, string>|null alamat dari Nominatim, atau null bila gagal
     */
    private function tanyaNominatim(float $latitude, float $longitude): ?array
    {
        try {
            return Cache::lock('nominatim', 10)->block(8, function () use ($latitude, $longitude): ?array {
                $jeda = 1.0 - (microtime(true) - (float) Cache::get('nominatim:terakhir', 0));
                if ($jeda > 0) {
                    usleep((int) ($jeda * 1_000_000));
                }

                try {
                    $response = Http::timeout(6)
                        ->withHeaders(['User-Agent' => config('app.name').' ('.config('app.url').')'])
                        ->get(self::URL, ['format' => 'jsonv2', 'lat' => $latitude, 'lon' => $longitude, 'zoom' => 18, 'addressdetails' => 1, 'accept-language' => 'id']);
                } finally {
                    Cache::put('nominatim:terakhir', microtime(true), 60);
                }

                return $response->successful() && is_array($response->json('address')) ? $response->json('address') : null;
            });
        } catch (LockTimeoutException|ConnectionException) {
            return null;
        }
    }

    /**
     * Desa di master data yang namanya sama dengan desa/kelurahan dari OpenStreetMap.
     * Bila ada nama desa yang sama di beberapa kecamatan, kecamatan dari OpenStreetMap dipakai untuk memilih.
     *
     * @param  array<string, string>  $address
     */
    private function cocokkanDesa(array $address): ?Desa
    {
        $namaDesa = $this->nama($address, ['village', 'suburb', 'hamlet', 'neighbourhood', 'quarter']);
        if ($namaDesa->isEmpty()) {
            return null;
        }

        $kandidat = Desa::with('kecamatan')->get()->filter(fn (Desa $desa): bool => $namaDesa->contains($this->normal($desa->desa)));
        if ($kandidat->count() > 1) {
            $namaKecamatan = $this->nama($address, ['town', 'municipality', 'city_district', 'district', 'city']);
            $kandidat = $kandidat->filter(fn (Desa $desa): bool => $namaKecamatan->contains($this->normal((string) $desa->kecamatan?->kecamatan)));
        }

        return $kandidat->count() === 1 ? $kandidat->first() : null;
    }

    /**
     * @param  array<string, string>  $address
     * @param  list<string>  $keys
     * @return Collection<int, string>
     */
    private function nama(array $address, array $keys): Collection
    {
        return collect($keys)->map(fn (string $key) => $address[$key] ?? null)->filter()->map(fn (string $nama) => $this->normal($nama))->values();
    }

    private function normal(string $nama): string
    {
        return Str::of($nama)->lower()->replaceMatches('/^(desa|kelurahan|kel\.)\s+/', '')->replaceMatches('/[^a-z0-9]/', '')->value();
    }
}
