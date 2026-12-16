<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LoketController;
use App\Http\Controllers\Admin\QueueAdminController;
use App\Http\Controllers\Admin\QueueSettingController;
use App\Http\Controllers\Admin\QrCodeController;
use App\Http\Controllers\Admin\RiwayatController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TvDisplayController as AdminTvDisplayController;
use App\Http\Controllers\AntrianController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PetugasLoketController;
use App\Http\Controllers\TvDisplayController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'showLogin']);

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/tv', [TvDisplayController::class, 'index'])->name('tv.index');
Route::get('/tv/data', [TvDisplayController::class, 'data'])->name('tv.data');
Route::get('/antrian', [AntrianController::class, 'create'])->name('antrian.create');
Route::post('/antrian', [AntrianController::class, 'store'])->name('antrian.store');
Route::get('/antrian/berhasil/{antrian}', [AntrianController::class, 'success'])->name('antrian.success');

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::resource('lokets', LoketController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::post('reset-antrian', [QueueAdminController::class, 'reset'])->name('queue.reset');
    Route::get('pengaturan-antrean', [QueueSettingController::class, 'edit'])->name('queue-settings.edit');
    Route::put('pengaturan-antrean', [QueueSettingController::class, 'update'])->name('queue-settings.update');
    Route::post('pengaturan-antrean/reset', [QueueSettingController::class, 'reset'])->name('queue-settings.reset');
    Route::get('riwayat', [RiwayatController::class, 'index'])->name('riwayat.index');
    Route::get('riwayat/pdf', [RiwayatController::class, 'pdf'])->name('riwayat.pdf');
    Route::get('riwayat/excel', [RiwayatController::class, 'excel'])->name('riwayat.excel');
    Route::get('laporan', [RiwayatController::class, 'index'])->name('reports.index');
    Route::get('laporan/pdf', [RiwayatController::class, 'pdf'])->name('reports.pdf');
    Route::get('laporan/excel', [RiwayatController::class, 'excel'])->name('reports.excel');
    Route::get('pengaturan', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('pengaturan', [SettingController::class, 'update'])->name('settings.update');
    Route::get('pengaturan/tv-display', [AdminTvDisplayController::class, 'edit'])->name('tv-display.edit');
    Route::post('pengaturan/tv-display', [AdminTvDisplayController::class, 'update'])->name('tv-display.update');
    Route::put('pengaturan/tv-display', [AdminTvDisplayController::class, 'update'])->name('tv-display.update.legacy');
    Route::delete('pengaturan/tv-display/video', [AdminTvDisplayController::class, 'destroy'])->name('tv-display.destroy');
    Route::get('pengaturan/qr-code', [QrCodeController::class, 'index'])->name('qrcode.index');
    Route::get('pengaturan/qr-code/png', [QrCodeController::class, 'png'])->name('qrcode.png');
});

Route::middleware(['auth', 'role:petugas'])->prefix('loket')->name('loket.')->group(function () {
    Route::get('/', [PetugasLoketController::class, 'index'])->name('index');
    Route::get('/current', [PetugasLoketController::class, 'current'])->name('current');
    Route::post('/next', [PetugasLoketController::class, 'next'])->name('next');
    Route::post('/mulai', [PetugasLoketController::class, 'start'])->name('start');
    Route::post('/panggil-ulang', [PetugasLoketController::class, 'recall'])->name('recall');
    Route::post('/skip', [PetugasLoketController::class, 'skip'])->name('skip');
    Route::post('/selesai', [PetugasLoketController::class, 'complete'])->name('complete');
});
