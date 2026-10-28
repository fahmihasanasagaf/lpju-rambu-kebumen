<?php

use App\Http\Controllers\QrCodeController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::view('/login', 'auth.login')->name('login');
Route::view('/aduan', 'complaints.create')->name('complaints.create');
Route::view('/aduan/cek', 'complaints.track')->name('complaints.track');

Route::get('/assets/lpju/{id}/qr', [QrCodeController::class, 'lpju'])->name('assets.lpju.qr');
Route::get('/assets/rambu/{id}/qr', [QrCodeController::class, 'rambu'])->name('assets.rambu.qr');
Route::get('/assets/lpju/{id}/qr/stiker', [QrCodeController::class, 'lpjuSticker'])->name('assets.lpju.qr.sticker');
Route::get('/assets/rambu/{id}/qr/stiker', [QrCodeController::class, 'rambuSticker'])->name('assets.rambu.qr.sticker');

Route::middleware('auth')->group(function () {
    Route::view('/dashboard', 'dashboard.index')->name('dashboard');
    Route::view('/complaints', 'complaints.index')->name('complaints.index');
    Route::view('/complaints/{id}', 'complaints.show')->name('complaints.show');
    Route::view('/assets/map', 'assets.map')->name('assets.map');
    Route::view('/assets/lpju', 'assets.lpju.index')->name('assets.lpju.index');
    Route::view('/assets/lpju/create', 'assets.lpju.create')->name('assets.lpju.create');
    Route::view('/assets/lpju/{id}', 'assets.lpju.show')->name('assets.lpju.show');
    Route::view('/assets/lpju/{id}/edit', 'assets.lpju.edit')->name('assets.lpju.edit');
    Route::view('/assets/rambu', 'assets.rambu.index')->name('assets.rambu.index');
    Route::view('/assets/rambu/create', 'assets.rambu.create')->name('assets.rambu.create');
    Route::view('/assets/rambu/{id}/edit', 'assets.rambu.edit')->name('assets.rambu.edit');
    Route::view('/assets/rambu/{id}', 'assets.rambu.show')->name('assets.rambu.show');
    Route::view('/history', 'history.index')->name('history.index');
    Route::view('/reports', 'reports.index')->name('reports.index');

    Route::middleware('role:admin')->group(function () {
        Route::view('/users', 'users.index')->name('users.index');
        Route::view('/users/create', 'users.create')->name('users.create');
    });
});
