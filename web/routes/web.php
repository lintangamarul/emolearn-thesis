<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\MuridController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->route('login');
    }

    return match (Auth::user()->role) {
        'admin' => redirect()->route('admin.dashboard'),
        'guru' => redirect()->route('guru.dashboard'),
        default => redirect()->route('murid.dashboard'),
    };
});

// Autentikasi Standar (Rate-Limited, Tanpa Bypass Demo)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.post');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/akun/password', [AuthController::class, 'updatePassword'])->name('account.password');
});

// Role: Murid
Route::middleware(['auth', 'role:murid,admin'])->prefix('murid')->name('murid.')->group(function () {
    Route::get('/', [MuridController::class, 'index'])->name('dashboard');
    Route::get('/sesi/{sesi}/refleksi', [MuridController::class, 'showForm'])->name('form');
    Route::post('/sesi/{sesi}/refleksi', [MuridController::class, 'submitForm'])->name('submit');
});

// Role: Guru (dan Admin untuk pemantauan)
Route::middleware(['auth', 'role:guru,admin'])->prefix('guru')->name('guru.')->group(function () {
    Route::get('/', [GuruController::class, 'dashboard'])->name('dashboard');
    Route::post('/sesi', [GuruController::class, 'storeSession'])->name('sesi.store');
    Route::post('/sesi/{sesi}/toggle', [GuruController::class, 'toggleSessionStatus'])->name('sesi.toggle');
    Route::get('/sesi/{sesi}', [GuruController::class, 'showSession'])->name('sesi.show');
    Route::get('/sesi/{sesi}/export-csv', [GuruController::class, 'exportSessionCsv'])->name('sesi.export');
    Route::post('/refleksi/{refleksi}/koreksi', [GuruController::class, 'correctPrediction'])->name('refleksi.correct');
    Route::post('/refleksi/{refleksi}/flag-review', [GuruController::class, 'flagForReview'])->name('refleksi.flag');
    Route::post('/rekomendasi/{rekomendasi}/status', [GuruController::class, 'updateRecommendationStatus'])->name('rekomendasi.status');

    // Impor CSV Google Forms (Dynamic Column Mapper)
    Route::get('/impor-csv', [GuruController::class, 'showImportForm'])->name('import.form');
    Route::post('/impor-csv/preview', [GuruController::class, 'previewImportCsv'])->name('import.preview');
    Route::post('/impor-csv/process', [GuruController::class, 'processImportCsv'])->name('import.process');

    // Komparasi Metode XAI (CNN N-Gram vs Integrated Gradients vs LIME)
    Route::post('/xai/compare', [GuruController::class, 'compareXaiAjax'])->name('xai.compare');
});

// Role: Admin
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::post('/pengaturan/ambang', [AdminController::class, 'updateThresholds'])->name('thresholds.update');
    Route::post('/media', [AdminController::class, 'storeMedia'])->name('media.store');
    Route::post('/model/{model}/activate', [AdminController::class, 'activateModel'])->name('model.activate');
    Route::get('/dataset/export', [AdminController::class, 'exportAnonymizedDataset'])->name('dataset.export');

    // Manajemen Akun & Master Data Produksi
    Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
    Route::post('/users/{user}/toggle', [AdminController::class, 'toggleUserActive'])->name('users.toggle');
    Route::post('/kelas', [AdminController::class, 'storeKelas'])->name('kelas.store');
    Route::post('/mapel', [AdminController::class, 'storeMapel'])->name('mapel.store');
});
