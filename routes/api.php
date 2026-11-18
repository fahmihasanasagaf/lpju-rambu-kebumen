<?php

use App\Http\Controllers\Api\AdminOverviewController;
use App\Http\Controllers\Api\AduanController;
use App\Http\Controllers\Api\ApilController;
use App\Http\Controllers\Api\AssetMapController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ComplaintStatusController;
use App\Http\Controllers\Api\DesaController;
use App\Http\Controllers\Api\HistoriController;
use App\Http\Controllers\Api\KategoriAsetController;
use App\Http\Controllers\Api\KecamatanController;
use App\Http\Controllers\Api\LpjuController;
use App\Http\Controllers\Api\NamaJalanController;
use App\Http\Controllers\Api\PasswordController;
use App\Http\Controllers\Api\PublicAssetController;
use App\Http\Controllers\Api\RambuController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\RuasJalanController;
use App\Http\Controllers\Api\SumberDanaController;
use App\Http\Controllers\Api\SummaryController;
use App\Http\Controllers\Api\UserManagementController;
use App\Http\Controllers\Api\WorkOverviewController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| Rute dikelompokkan menurut siapa yang boleh memakainya:
|   1. Autentikasi      login dan logout dengan token
|   2. Publik           tanpa login: peta landing, aduan warga, cek status aduan
|   3. Admin & operator panel kerja petugas
|   4. Khusus admin     hapus data, master data wilayah, kelola pengguna
| Daftar lengkap endpoint ada di API.md.
*/

/*
|--------------------------------------------------------------------------
| 1. Autentikasi
|--------------------------------------------------------------------------
| Hanya token (Sanctum), tanpa sesi browser. Halaman panel login lewat routes/web.php.
*/

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum')->name('api.logout');

Route::get('/user', fn (Request $request) => $request->user())->middleware('auth:sanctum');

/*
|--------------------------------------------------------------------------
| 2. Publik
|--------------------------------------------------------------------------
*/

Route::get('/assets/map', AssetMapController::class);
Route::get('/public/assets', [PublicAssetController::class, 'index']);
Route::get('/public/assets/{type}/{id}', [PublicAssetController::class, 'show']);
Route::get('/public/aduan/{kode}', ComplaintStatusController::class)->middleware('throttle:cek-aduan');
Route::apiResource('aduan', AduanController::class)->only(['store'])->middleware('throttle:aduan');

Route::apiResource('lpju', LpjuController::class)->only(['index']);
Route::apiResource('rambu', RambuController::class)->only(['index']);
Route::apiResource('apil', ApilController::class)->only(['index']);
Route::apiResource('sumber-dana', SumberDanaController::class)->only(['index', 'show']);

/*
|--------------------------------------------------------------------------
| 3. Admin dan operator
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'password.changed', 'role:admin,operator'])->group(function () {
    // Master data wilayah: dibaca oleh form aset, filter, dan laporan.
    Route::apiResource('kecamatan', KecamatanController::class)->only(['index', 'show']);
    Route::apiResource('desa', DesaController::class)->only(['index', 'show']);
    Route::apiResource('sumber-dana', SumberDanaController::class)->only(['store', 'update']);
    Route::apiResource('kategori-aset', KategoriAsetController::class)->only(['index']);

    // Aset dan aduan.
    // Beberapa aset (LPJU, rambu, APIL) di satu ruas jalan sekaligus.
    Route::post('/aset/ruas-jalan', RuasJalanController::class);
    Route::apiResource('lpju', LpjuController::class)->only(['show', 'store', 'update']);
    Route::apiResource('rambu', RambuController::class)->only(['show', 'store', 'update']);
    Route::apiResource('apil', ApilController::class)->only(['show', 'store', 'update']);
    // /aduan/summary didaftarkan sebelum /aduan/{aduan} agar "summary" tidak dibaca sebagai id.
    Route::get('/aduan/summary', [AduanController::class, 'summary']);
    Route::apiResource('aduan', AduanController::class)->only(['index', 'show', 'update']);
    Route::apiResource('histori', HistoriController::class)->only(['index', 'show']);

    // Dashboard, laporan, dan akun.
    Route::get('/overview', WorkOverviewController::class);
    Route::get('/overview/queue/{status}', [WorkOverviewController::class, 'queuePage']);
    Route::get('/summary', SummaryController::class);
    Route::get('/nama-jalan', NamaJalanController::class)->middleware('throttle:60,1');
    Route::get('/reports/installation-repair', ReportController::class);
    Route::get('/reports/asset-condition', [ReportController::class, 'condition']);
    Route::put('/password', PasswordController::class)->name('api.password');
});

/*
|--------------------------------------------------------------------------
| 4. Khusus admin
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'password.changed', 'role:admin'])->group(function () {
    // Master data: tambah, ubah, dan hapus wilayah dan kategori aset; hapus sumber dana.
    Route::apiResource('kecamatan', KecamatanController::class)->only(['store', 'update', 'destroy']);
    Route::apiResource('desa', DesaController::class)->only(['store', 'update', 'destroy']);
    Route::apiResource('sumber-dana', SumberDanaController::class)->only(['destroy']);
    Route::apiResource('kategori-aset', KategoriAsetController::class)->only(['store', 'update', 'destroy']);

    // Hapus aset dan aduan.
    Route::apiResource('lpju', LpjuController::class)->only(['destroy']);
    Route::apiResource('rambu', RambuController::class)->only(['destroy']);
    Route::apiResource('apil', ApilController::class)->only(['destroy']);
    Route::apiResource('aduan', AduanController::class)->only(['destroy']);

    Route::prefix('admin')->group(function () {
        Route::get('/overview', AdminOverviewController::class);
        Route::get('/users', [UserManagementController::class, 'index']);
        Route::get('/users/{id}', [UserManagementController::class, 'show']);
        Route::post('/users', [UserManagementController::class, 'store']);
        Route::put('/users/{id}', [UserManagementController::class, 'update']);
        Route::post('/users/{id}/reset-password', [UserManagementController::class, 'resetPassword']);
        Route::delete('/users/{id}', [UserManagementController::class, 'destroy']);
    });
});
