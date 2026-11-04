<?php

use App\Http\Controllers\Api\AdminOverviewController;
use App\Http\Controllers\Api\AduanController;
use App\Http\Controllers\Api\AssetMapController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ComplaintStatusController;
use App\Http\Controllers\Api\DesaController;
use App\Http\Controllers\Api\HistoriController;
use App\Http\Controllers\Api\KecamatanController;
use App\Http\Controllers\Api\LpjuController;
use App\Http\Controllers\Api\PasswordController;
use App\Http\Controllers\Api\PublicAssetController;
use App\Http\Controllers\Api\RambuController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SumberDanaController;
use App\Http\Controllers\Api\SummaryController;
use App\Http\Controllers\Api\UserManagementController;
use App\Http\Controllers\Api\WorkOverviewController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Endpoint umum
|--------------------------------------------------------------------------
*/

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware(['auth:sanctum', 'role:admin,operator'])->group(function () {
    Route::apiResource('kecamatan', KecamatanController::class)->only(['index', 'show']);
    Route::apiResource('desa', DesaController::class)->only(['index', 'show']);
});

Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::apiResource('kecamatan', KecamatanController::class)->only(['store', 'update', 'destroy']);
    Route::apiResource('desa', DesaController::class)->only(['store', 'update', 'destroy']);
});

// Login/logout berjalan pada group "web" agar session browser terbentuk
// dan halaman internal bisa dijaga middleware auth; API lain tetap stateless.
Route::middleware('web')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::post('/logout', [AuthController::class, 'logout'])
        ->middleware('auth:sanctum');
});

/*
|--------------------------------------------------------------------------
| Endpoint publik
|--------------------------------------------------------------------------
*/

Route::apiResource('sumber-dana', SumberDanaController::class)
    ->only(['index', 'show']);

Route::apiResource('lpju', LpjuController::class)
    ->only(['index']);

Route::apiResource('rambu', RambuController::class)
    ->only(['index']);

Route::get('/assets/map', AssetMapController::class);
Route::get('/public/assets', [PublicAssetController::class, 'index']);
Route::get('/public/assets/{type}/{id}', [PublicAssetController::class, 'show']);
Route::get('/public/aduan/{kode}', ComplaintStatusController::class)->middleware('throttle:cek-aduan');

Route::apiResource('aduan', AduanController::class)
    ->only(['store'])
    ->middleware('throttle:aduan');

Route::middleware(['auth:sanctum', 'role:admin,operator'])->group(function () {
    Route::apiResource('histori', HistoriController::class)
        ->only(['index', 'show']);
});

/*
|--------------------------------------------------------------------------
| Endpoint Admin dan Operator
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'role:admin,operator'])->group(function () {
    Route::get('/reports/installation-repair', ReportController::class);
    Route::get('/summary', SummaryController::class);
    Route::get('/overview', WorkOverviewController::class);
    Route::get('/overview/queue/{status}', [WorkOverviewController::class, 'queuePage']);
    Route::put('/password', PasswordController::class);
    Route::get('/aduan/summary', [AduanController::class, 'summary']);

    Route::apiResource('sumber-dana', SumberDanaController::class)
        ->only(['store', 'update']);

    Route::apiResource('lpju', LpjuController::class)
        ->only(['show', 'store', 'update']);

    Route::apiResource('rambu', RambuController::class)
        ->only(['show', 'store', 'update']);

    Route::apiResource('aduan', AduanController::class)
        ->only(['index', 'show', 'update']);
});

Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/overview', AdminOverviewController::class);
    Route::get('/users', [UserManagementController::class, 'index']);
    Route::get('/users/{id}', [UserManagementController::class, 'show']);
    Route::post('/users', [UserManagementController::class, 'store']);
    Route::put('/users/{id}', [UserManagementController::class, 'update']);
    Route::post('/users/{id}/reset-password', [UserManagementController::class, 'resetPassword']);
    Route::delete('/users/{id}', [UserManagementController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| Endpoint khusus Admin
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::apiResource('sumber-dana', SumberDanaController::class)
        ->only(['destroy']);

    Route::apiResource('lpju', LpjuController::class)
        ->only(['destroy']);

    Route::apiResource('rambu', RambuController::class)
        ->only(['destroy']);

    Route::apiResource('aduan', AduanController::class)
        ->only(['destroy']);
});
