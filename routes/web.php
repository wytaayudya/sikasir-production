<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Distributor\SupplyRequestController;
use App\Http\Controllers\Kasir\AuditLogController;
use App\Http\Controllers\Kasir\DashboardController;
use App\Http\Controllers\Kasir\DistributorController;
use App\Http\Controllers\Kasir\PosController;
use App\Http\Controllers\Kasir\ProductController;
use App\Http\Controllers\Kasir\ReceivingController;
use App\Http\Controllers\Kasir\ReportController;
use App\Http\Controllers\Kasir\ShiftController;
use App\Http\Controllers\Kasir\StockOpnameController;
use App\Http\Controllers\Kasir\TransactionHistoryController;
use App\Http\Controllers\Kasir\UserController;
use App\Http\Controllers\QrisController;
use App\Http\Controllers\QrisWebhookController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->route('login');
    }

    $user = Auth::user();
    if ($user->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    if ($user->isDistributor()) {
        return redirect()->route('distributor.dashboard');
    }

    return $user->hasPosAccess()
        ? redirect()->route('pos.index')
        : redirect()->route('kasir.dashboard');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/admin/login', [AuthController::class, 'showAdminLogin'])->name('admin.login');
    Route::post('/admin/login', [AuthController::class, 'adminLogin'])->name('admin.login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::post('/webhooks/qris', QrisWebhookController::class)->name('webhooks.qris');

Route::middleware('auth')->group(function () {
    Route::get('/qris/{transaction}/image', [QrisController::class, 'image'])->name('qris.image');
    Route::get('/qris/{transaction}/status', [QrisController::class, 'status'])->name('qris.status');
    Route::post('/qris/{transaction}/check', [QrisController::class, 'check'])->name('qris.check');
    Route::post('/qris/{transaction}/cancel', [QrisController::class, 'cancel'])->name('qris.cancel');
});

// Hak Akses 1: Kasir — Mode POS (Transaksi & Tutup Kasir)
Route::middleware(['auth', 'role.kasir', 'kasir.access:pos'])->group(function () {
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pos/cart/add', [PosController::class, 'addToCart'])->name('pos.cart.add');
    Route::post('/pos/cart/update', [PosController::class, 'updateCart'])->name('pos.cart.update');
    Route::post('/pos/cart/remove', [PosController::class, 'removeFromCart'])->name('pos.cart.remove');
    Route::post('/pos/cart/clear', [PosController::class, 'clearCart'])->name('pos.cart.clear');
    Route::post('/pos/checkout', [PosController::class, 'checkout'])->name('pos.checkout');
    Route::post('/pos/hold/{transaction}/resume', [PosController::class, 'resumeHold'])->name('pos.hold.resume');
    Route::delete('/pos/hold/{transaction}', [PosController::class, 'cancelHold'])->name('pos.hold.cancel');
    Route::get('/pos/receipt/{transaction}', [PosController::class, 'receipt'])->name('pos.receipt');
    Route::get('/transactions', [TransactionHistoryController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/{transaction}/qris', [TransactionHistoryController::class, 'qris'])->name('transactions.qris');

    Route::get('/shifts', [ShiftController::class, 'index'])->name('shifts.index');
    Route::post('/shifts/open', [ShiftController::class, 'open'])->name('shifts.open');
    Route::post('/shifts/close', [ShiftController::class, 'close'])->name('shifts.close');
});

// Hak Akses 2: Kasir — Mode Admin Toko (Pengelolaan Produk, Stok, Laporan, Audit, Pengguna)
Route::middleware(['auth', 'role.kasir', 'kasir.access:admin'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('kasir.dashboard');

    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::patch('/products/{product}/toggle', [ProductController::class, 'toggleActive'])->name('products.toggle');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

    Route::post('/products/categories', [ProductController::class, 'storeCategory'])->name('products.categories.store');
    Route::put('/products/categories/{category}', [ProductController::class, 'updateCategory'])->name('products.categories.update');
    Route::delete('/products/categories/{category}', [ProductController::class, 'destroyCategory'])->name('products.categories.destroy');

    Route::get('/distributors', [DistributorController::class, 'index'])->name('distributors.index');
    Route::post('/distributors', [DistributorController::class, 'store'])->name('distributors.store');
    Route::put('/distributors/{distributor}', [DistributorController::class, 'update'])->name('distributors.update');
    Route::patch('/distributors/{distributor}/toggle', [DistributorController::class, 'toggleActive'])->name('distributors.toggle');
    Route::delete('/distributors/{distributor}', [DistributorController::class, 'destroy'])->name('distributors.destroy');

    Route::get('/receiving', [ReceivingController::class, 'index'])->name('receiving.index');
    Route::post('/receiving/po', [ReceivingController::class, 'storePo'])->name('receiving.po.store');
    Route::post('/receiving/po/{purchaseOrder}/send-email', [ReceivingController::class, 'sendPoEmail'])->name('receiving.po.send-email');
    Route::post('/receiving/po/{purchaseOrder}/receive', [ReceivingController::class, 'receive'])->name('receiving.po.receive');

    Route::get('/opname', [StockOpnameController::class, 'index'])->name('opname.index');
    Route::post('/opname', [StockOpnameController::class, 'store'])->name('opname.store');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/toggle', [UserController::class, 'toggleActive'])->name('users.toggle');
});

// Distributor (Pemasok)
Route::middleware(['auth', 'role.distributor'])->prefix('distributor')->name('distributor.')->group(function () {
    Route::get('/supply', [SupplyRequestController::class, 'index'])->name('dashboard');
    Route::post('/supply/{purchaseOrder}/approve', [SupplyRequestController::class, 'approve'])->name('supply.approve');
    Route::post('/supply/{purchaseOrder}/reject', [SupplyRequestController::class, 'reject'])->name('supply.reject');
});

// Admin (Pengelola Laporan)
Route::middleware(['auth', 'role.admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/payments', [AdminPaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/{transaction}', [AdminPaymentController::class, 'show'])->name('payments.show');
});
