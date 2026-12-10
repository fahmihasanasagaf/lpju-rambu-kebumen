<?php

use App\Http\Controllers\Web\AccountController;
use App\Http\Controllers\Web\AduanController;
use App\Http\Controllers\Web\AmbilTitikController;
use App\Http\Controllers\Web\ApilController;
use App\Http\Controllers\Web\AsetLainController;
use App\Http\Controllers\Web\AssetImportController;
use App\Http\Controllers\Web\AssetListController;
use App\Http\Controllers\Web\AssetMapController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\DesaController;
use App\Http\Controllers\Web\HistoriController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\JenisAsetController;
use App\Http\Controllers\Web\KategoriAsetController;
use App\Http\Controllers\Web\KecamatanController;
use App\Http\Controllers\Web\LpjuController;
use App\Http\Controllers\Web\MasterDataController;
use App\Http\Controllers\Web\PetaController;
use App\Http\Controllers\Web\QrCodeController;
use App\Http\Controllers\Web\RambuController;
use App\Http\Controllers\Web\ReferensiController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\RuasJalanController;
use App\Http\Controllers\Web\SumberDanaController;
use App\Http\Controllers\Web\UserManagementController;
use Illuminate\Support\Facades\Route;

/*
| Rute untuk halaman web: halaman beserta data dan simpannya, dengan login sesi
| (controller di App\Http\Controllers\Web). Pemakai API seperti aplikasi mobile memakai
| routes/api.php dengan token. Logika yang sama ada di App\Services.
*/

Route::get('/', HomeController::class)->name('home');

Route::get('/login', [AuthController::class, 'create'])->name('login');
Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:login')->name('login.store');
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');
Route::get('/aduan', [AduanController::class, 'create'])->name('complaints.create');
Route::get('/aduan/cek', [AduanController::class, 'track'])->name('complaints.track');
Route::get('/peta/data', [PetaController::class, 'markers'])->name('peta.data');
Route::get('/peta/aset/{jenis}/{id}', [PetaController::class, 'asset'])->whereNumber('id')->name('peta.aset');
Route::post('/aduan', [AduanController::class, 'store'])->middleware('throttle:aduan')->name('complaints.store');
Route::get('/aduan/status/{kode}', [AduanController::class, 'status'])->middleware('throttle:cek-aduan')->name('complaints.status');

Route::get('/assets/lpju/{id}/qr', [QrCodeController::class, 'lpju'])->name('assets.lpju.qr');
Route::get('/assets/rambu/{id}/qr', [QrCodeController::class, 'rambu'])->name('assets.rambu.qr');
Route::get('/assets/lpju/{id}/qr/stiker', [QrCodeController::class, 'lpjuSticker'])->name('assets.lpju.qr.sticker');
Route::get('/assets/rambu/{id}/qr/stiker', [QrCodeController::class, 'rambuSticker'])->name('assets.rambu.qr.sticker');
Route::get('/assets/apil/{id}/qr', [QrCodeController::class, 'apil'])->name('assets.apil.qr');
Route::get('/assets/apil/{id}/qr/stiker', [QrCodeController::class, 'apilSticker'])->name('assets.apil.qr.sticker');

Route::middleware(['auth', 'password.changed'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/data', [DashboardController::class, 'work'])->name('dashboard.data');
    Route::get('/dashboard/antrean/{status}', [DashboardController::class, 'queue'])->name('dashboard.queue');
    Route::get('/dashboard/admin-data', [DashboardController::class, 'admin'])->middleware('role:admin')->name('dashboard.admin-data');
    Route::get('/complaints', [AduanController::class, 'index'])->name('complaints.index');
    Route::get('/complaints/data', [AduanController::class, 'list'])->name('complaints.list');
    Route::get('/complaints/{id}', [AduanController::class, 'show'])->whereNumber('id')->name('complaints.show');
    Route::get('/complaints/{id}/data', [AduanController::class, 'detail'])->whereNumber('id')->name('complaints.detail');
    Route::put('/complaints/{id}/status', [AduanController::class, 'updateStatus'])->whereNumber('id')->name('complaints.update-status');
    Route::get('/assets/map', AssetMapController::class)->name('assets.map');
    Route::get('/peta/lain', [PetaController::class, 'otherMarkers'])->name('peta.lain');
    // Tambah beberapa LPJU, rambu, dan APIL di satu ruas jalan sekaligus.
    Route::get('/assets/ruas-jalan', [RuasJalanController::class, 'create'])->name('assets.ruas-jalan.create');
    Route::post('/assets/ruas-jalan', [RuasJalanController::class, 'store'])->name('assets.ruas-jalan.store');
    // Ambil titik di lapangan: simpan lokasi GPS HP ke aset yang belum punya koordinat.
    Route::get('/assets/ambil-titik', [AmbilTitikController::class, 'create'])->name('assets.ambil-titik');
    Route::patch('/assets/ambil-titik/{jenis}/{id}', [AmbilTitikController::class, 'update'])->whereIn('jenis', ['lpju', 'rambu', 'apil'])->whereNumber('id')->name('assets.ambil-titik.update');
    // Import banyak aset dari file Excel sesuai template.
    Route::get('/assets/import', [AssetImportController::class, 'create'])->name('assets.import.create');
    Route::post('/assets/import', [AssetImportController::class, 'store'])->name('assets.import.store');
    // Data Aset: semua jenis aset dalam satu daftar.
    Route::get('/assets', [AssetListController::class, 'index'])->name('assets.index');
    Route::get('/assets/data', [AssetListController::class, 'list'])->name('assets.list');
    Route::get('/assets/ekspor', [AssetListController::class, 'export'])->name('assets.export');
    Route::get('/assets/stiker', [AssetListController::class, 'stiker'])->name('assets.stiker');
    Route::patch('/assets/kewenangan', [AssetListController::class, 'aturKewenangan'])->middleware('role:admin')->name('assets.kewenangan');
    // Aset: halaman dan data halamannya. Hapus khusus admin, sama seperti di API.
    foreach (['lpju' => LpjuController::class, 'rambu' => RambuController::class, 'apil' => ApilController::class] as $jenis => $controller) {
        Route::prefix("assets/{$jenis}")->name("assets.{$jenis}.")->controller($controller)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::get('/data', 'list')->name('list');
            Route::post('/', 'store')->name('store');
            Route::get('/{id}', 'show')->whereNumber('id')->name('show');
            Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('edit');
            Route::get('/{id}/data', 'detail')->whereNumber('id')->name('detail');
            Route::put('/{id}', 'update')->whereNumber('id')->name('update');
            Route::delete('/{id}', 'destroy')->whereNumber('id')->middleware('role:admin')->name('destroy');
        });
    }
    // Aset dari jenis tambahan Master data (misalnya marka jalan). Hapus khusus admin.
    Route::prefix('assets/lain/{jenisAset}')->name('assets.lain.')->controller(AsetLainController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/data', 'list')->name('list');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{aset}/edit', 'edit')->name('edit');
        Route::put('/{aset}', 'update')->name('update');
        Route::delete('/{aset}', 'destroy')->middleware('role:admin')->name('destroy');
    });
    Route::get('/referensi/petugas', [ReferensiController::class, 'petugas'])->name('referensi.petugas');
    Route::get('/referensi/kecamatan', [ReferensiController::class, 'kecamatan'])->name('referensi.kecamatan');
    Route::get('/referensi/desa', [ReferensiController::class, 'desa'])->name('referensi.desa');
    Route::get('/referensi/sumber-dana', [ReferensiController::class, 'sumberDana'])->name('referensi.sumber-dana');
    Route::get('/referensi/nama-jalan', [ReferensiController::class, 'namaJalan'])->middleware('throttle:60,1')->name('referensi.nama-jalan');
    Route::get('/referensi/aset-terdekat', [ReferensiController::class, 'asetTerdekat'])->name('referensi.aset-terdekat');

    Route::get('/history', [HistoriController::class, 'index'])->name('history.index');
    Route::get('/history/data', [HistoriController::class, 'data'])->name('history.data');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/data', [ReportController::class, 'data'])->name('reports.data');
    Route::get('/akun/kata-sandi', [AccountController::class, 'edit'])->name('account.password');
    Route::put('/akun/kata-sandi', [AccountController::class, 'updatePassword'])->name('account.password.update');

    Route::middleware('role:admin')->group(function () {
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserManagementController::class, 'create'])->name('users.create');
        Route::get('/users/data', [UserManagementController::class, 'list'])->name('users.list');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::post('/users/{id}/reset-password', [UserManagementController::class, 'resetPassword'])->whereNumber('id')->name('users.reset-password');
        Route::delete('/users/{id}', [UserManagementController::class, 'destroy'])->whereNumber('id')->name('users.destroy');
        Route::get('/master-data', [MasterDataController::class, 'index'])->name('master-data.index');
        Route::get('/master-data/data', [MasterDataController::class, 'data'])->name('master-data.data');
        Route::resource('master-data/kecamatan', KecamatanController::class)->only(['store', 'update', 'destroy'])->names('master-data.kecamatan');
        Route::resource('master-data/desa', DesaController::class)->only(['store', 'update', 'destroy'])->names('master-data.desa');
        Route::resource('master-data/sumber-dana', SumberDanaController::class)->only(['store', 'update', 'destroy'])->names('master-data.sumber-dana');
        Route::resource('master-data/jenis-aset', JenisAsetController::class)->only(['store', 'update', 'destroy'])->names('master-data.jenis-aset')->parameters(['jenis-aset' => 'jenisAset']);
        Route::resource('master-data/kategori-aset', KategoriAsetController::class)->only(['store', 'update', 'destroy'])->names('master-data.kategori-aset');
    });
});
