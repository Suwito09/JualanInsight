<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SubscriptionController;
use Illuminate\Support\Facades\Route;

// Hari 6-7 SaaS: landing publik di root; pengguna login dialihkan ke dashboard.
Route::get('/', [LandingController::class, 'show'])->name('landing');

// Syarat & Ketentuan v1.0 (1 Des 2026): halaman publik, ditautkan dari
// footer dan wajib dicentang sebelum mendaftar.
Route::get('/syarat-ketentuan', [LegalController::class, 'syaratKetentuan'])->name('syarat-ketentuan');

// Hari 8-9 SaaS: webhook Midtrans (tanpa login, tanpa CSRF — signature diverifikasi).
Route::post('/webhook/midtrans', [SubscriptionController::class, 'webhook'])->name('midtrans.webhook');

// Auth.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/lupa-password', [PasswordResetController::class, 'mintaForm'])->name('password.request');
    Route::post('/lupa-password', [PasswordResetController::class, 'kirimTautan'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'aturForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'atur'])->middleware('throttle:5,1')->name('password.update');
    Route::post('/demo-login', [AuthController::class, 'demoLogin'])->middleware('throttle:5,1')->name('demo.login');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Verifikasi email (mail driver log — link muncul di storage/logs/laravel.log).
Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [AuthController::class, 'showVerifyNotice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verify'])->middleware('signed')->name('verification.verify');
    Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])->middleware('throttle:3,1')->name('verification.send');
});

// Semua fitur di bawah ini butuh login + email terverifikasi (toko tunggal).
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('home');
    Route::get('/insight', [DashboardController::class, 'insights'])->name('insights');
    Route::get('/onboarding', [OnboardingController::class, 'index'])->name('onboarding');

    // Hari 8-9 SaaS: langganan & pembayaran.
    Route::get('/langganan', [SubscriptionController::class, 'index'])->name('langganan.index');
    Route::post('/langganan/bayar', [SubscriptionController::class, 'bayar'])->name('langganan.bayar');

    Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
    // Hari 6-7 SaaS: rute impor harus di atas /produk/{product} agar
    // "impor" tidak ditangkap sebagai ID produk.
    Route::get('/produk/impor', [ProductController::class, 'showImport'])->name('products.importForm');
    Route::post('/produk/impor', [ProductController::class, 'import'])->name('products.import');
    Route::get('/produk/template.csv', [ProductController::class, 'template'])->name('products.template');
    Route::get('/produk/tambah', [ProductController::class, 'create'])->name('products.create');
    Route::post('/produk', [ProductController::class, 'store'])->name('products.store');
    Route::get('/produk/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
    Route::put('/produk/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/produk/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    Route::post('/produk/{product}/toggle-aktif', [ProductController::class, 'toggleAktif'])->name('products.toggleAktif');
    Route::get('/produk/{product}', [ProductController::class, 'show'])->name('products.show');

    Route::get('/transaksi', [SaleController::class, 'index'])->name('sales.index');
    Route::get('/transaksi/tambah', [SaleController::class, 'create'])->name('sales.create');
    Route::post('/transaksi', [SaleController::class, 'store'])->name('sales.store');
    Route::get('/transaksi/export.csv', [SaleController::class, 'exportCsv'])->name('sales.exportCsv');

    // Mode Kasir: scan/ketuk produk, bayar, struk keluar, penjualan
    // otomatis masuk dashboard & insight (satu checkout = satu struk).
    Route::get('/kasir', [KasirController::class, 'index'])->name('kasir.index');
    Route::post('/kasir/bayar', [KasirController::class, 'bayar'])->name('kasir.bayar');
    Route::get('/kasir/struk/{kode}', [KasirController::class, 'struk'])->name('kasir.struk');

    // Admin.
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/audit', [AdminController::class, 'auditLogs'])->name('audit');

        // Moderasi toko (1 Des 2026): blokir/buka blokir, reset kata sandi
        // pemilik, dan hapus toko yang melanggar ketentuan.
        Route::get('/toko', [AdminController::class, 'toko'])->name('toko');
        Route::post('/toko/{store}/blokir', [AdminController::class, 'blokir'])->name('toko.blokir');
        Route::post('/toko/{store}/buka-blokir', [AdminController::class, 'bukaBlokir'])->name('toko.bukaBlokir');
        Route::post('/toko/{store}/reset-kata-sandi', [AdminController::class, 'resetKataSandi'])->name('toko.resetKataSandi');
        Route::delete('/toko/{store}', [AdminController::class, 'hapusToko'])->name('toko.hapus');
    });
});
