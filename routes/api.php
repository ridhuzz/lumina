<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AppConfigController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BannerController;
use App\Http\Controllers\Api\CardController;
use App\Http\Controllers\Api\FrontModuleController;
use App\Http\Controllers\Api\HomeWidgetsController;
use App\Http\Controllers\Api\ModuleIconController;
use App\Http\Controllers\Api\StatementController;
use App\Http\Controllers\Api\TransferController;
use App\Http\Controllers\Api\YearlyStatementController;
use Illuminate\Support\Facades\Route;

/*
| Lumina API — semua route berawalan /api.
| Login TIDAK dibatasi (aplikasi demo untuk tugas akhir): login biometrik
| berulang tidak pernah kena "Too Many Attempts".
*/

Route::get('/health', fn () => ['status' => 'ok', 'app' => config('app.name')]);

Route::post('/auth/login', [AuthController::class, 'login']);

// Identitas aplikasi & banner promo (publik: tampil sebelum nasabah masuk).
Route::middleware('throttle:120,1')->group(function () {
    Route::get('/app-config', [AppConfigController::class, 'show']);
    Route::get('/app-config/logo', [AppConfigController::class, 'logo']);
    Route::get('/app-config/logo-white', [AppConfigController::class, 'logoWhite']);
    Route::get('/app-config/card-background', [AppConfigController::class, 'cardBackground']);
    Route::get('/app-config/card-icon', [AppConfigController::class, 'cardIcon']);

    Route::get('/banners', [BannerController::class, 'index']);
    Route::get('/banners/{id}/image', [BannerController::class, 'image'])->whereNumber('id');

    // Ikon unggahan modul Menu Utama.
    Route::get('/modules/{id}/icon', ModuleIconController::class)->whereNumber('id');

    // Modul halaman depan (akses cepat & Layanan Lain) dan ikon unggahannya.
    Route::get('/front-menu', [FrontModuleController::class, 'index']);
    Route::get('/front-modules/{id}/icon', [FrontModuleController::class, 'icon'])->whereNumber('id');

    // Gambar kartu nasabah (hanya gambarnya; datanya lewat /cards yang butuh login).
    Route::get('/cards/{id}/image', [CardController::class, 'image'])->whereNumber('id');
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::get('/accounts/me', [AccountController::class, 'me']);
    Route::get('/payees', [AccountController::class, 'payees']);
    Route::get('/transactions', [AccountController::class, 'transactions']);
    Route::get('/cards', [CardController::class, 'index']);
    // Kepesertaan (aplikasi JAMO: Kartu Digital Anda), aktif maupun nonaktif.
    Route::get('/memberships', [AccountController::class, 'memberships']);

    // Widget beranda & cek penerima (dipakai aplikasi Kiki).
    Route::get('/menu', [HomeWidgetsController::class, 'menu']);
    Route::get('/rates', [HomeWidgetsController::class, 'rates']);
    Route::get('/cashflow', [HomeWidgetsController::class, 'cashflow']);
    Route::post('/transfer/inquiry', [HomeWidgetsController::class, 'inquiry'])->middleware('throttle:30,1');

    Route::get('/statements', [StatementController::class, 'index']);
    Route::get('/statements/{id}/file', [StatementController::class, 'file'])->whereNumber('id');

    // Laporan tahunan RSJHT (aplikasi JAMO): PDF unggahan admin, satu per tahun per No. KPJ.
    Route::get('/yearly-statements', [YearlyStatementController::class, 'index']);
    Route::get('/yearly-statements/{id}/file', [YearlyStatementController::class, 'file'])->whereNumber('id');

    Route::post('/transfers', [TransferController::class, 'store'])->middleware('throttle:30,1');
});
