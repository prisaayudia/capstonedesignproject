<?php

use App\Http\Controllers\AdDataController;
use App\Http\Controllers\AdvertisingAnalyticsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClusteringController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ForecastingController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\PlatformComparisonController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

// Protected Application Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // 1. Dashboard Utama
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // 2. Advertising Analytics (GoFood, GrabFood, ShopeeFood)
    Route::get('/analytics', [AdvertisingAnalyticsController::class, 'index'])->name('analytics.index');

    // 3. Perbandingan Platform
    Route::get('/platform-comparison', [PlatformComparisonController::class, 'index'])->name('platform-comparison.index');

    // 4. Data Iklan (Lihat untuk Admin & Owner; Tambah/Ubah/Hapus khusus Admin)
    Route::get('/ad-data', [AdDataController::class, 'index'])->name('ad-data.index');
    Route::get('/ad-data/export/csv', [AdDataController::class, 'exportCsv'])->name('ad-data.export');

    Route::middleware('role:admin')->group(function () {
        Route::get('/ad-data/create', [AdDataController::class, 'create'])->name('ad-data.create');
        Route::post('/ad-data/parse-file', [AdDataController::class, 'parseFile'])->name('ad-data.parse-file');
        Route::get('/ad-data/sample-template', [AdDataController::class, 'downloadSampleCsv'])->name('ad-data.sample-template');
        Route::post('/ad-data', [AdDataController::class, 'store'])->name('ad-data.store');
        Route::get('/ad-data/{campaign}/edit', [AdDataController::class, 'edit'])->name('ad-data.edit');
        Route::put('/ad-data/{campaign}', [AdDataController::class, 'update'])->name('ad-data.update');
        Route::delete('/ad-data/{campaign}', [AdDataController::class, 'destroy'])->name('ad-data.destroy');

        // Mengelola Akun Pengguna (Khusus Admin Keuangan)
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');

        Route::delete('/reports/archive/{archive}', [ReportController::class, 'destroyArchive'])->name('reports.archive.destroy');
    });

    // 5. Machine Learning – K-Means Clustering & Rekomendasi
    Route::get('/clustering', [ClusteringController::class, 'index'])->name('clustering.index');
    Route::get('/machine-learning', [ClusteringController::class, 'index']);
    Route::post('/clustering/run', [ClusteringController::class, 'run'])->name('clustering.run');
    Route::post('/clustering/recommendations/{recommendation}/feedback', [ClusteringController::class, 'storeFeedback'])->name('clustering.feedback');
    Route::get('/clustering/export', [ClusteringController::class, 'exportCsv'])->name('clustering.export');

    // 5b. Forecasting Biaya Iklan (Admin & Owner)
    Route::get('/forecasting', [ForecastingController::class, 'index'])->name('forecasting.index');
    Route::post('/forecasting/predict', [ForecastingController::class, 'predict'])->name('forecasting.predict');

    // 6. Laporan & Rekapitulasi
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/generate', [ReportController::class, 'generate'])->name('reports.generate');

    // 7. Pengaturan & Profil
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');

    // 8. Panduan & Materi Edukasi Web
    Route::get('/guide', [GuideController::class, 'index'])->name('guide.index');
});
