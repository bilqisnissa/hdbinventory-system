<?php

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\StockInController;
use App\Http\Controllers\StockOutController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;
use Google\Client;
use Illuminate\Http\Request;

// ─── Auth Routes (manual, tanpa laravel/ui) ───────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login',  [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);

    Route::get('/register',  [RegisterController::class, 'showForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

// ─── Protected Routes ──────────────────────────────────────────────────────
Route::middleware(['auth'])->group(function () {

    Route::get('/',          [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Items
    Route::resource('items', ItemController::class)->except(['show']);
    Route::get('/items/import',  [ItemController::class, 'importForm'])->name('items.import.form');
    Route::post('/items/import', [ItemController::class, 'import'])->name('items.import');

    // Stok Masuk
    Route::resource('stock-in', StockInController::class)->only(['index', 'create', 'store']);

    // Stok Keluar (semua role yang punya permission)
    Route::resource('stock-out', StockOutController::class)->only(['index', 'create', 'store']);

    // Approval — khusus super-admin
    Route::middleware('role:super-admin')->group(function () {
        Route::get('/approvals', [\App\Http\Controllers\ApprovalController::class, 'index'])
            ->name('stock-out.approval');
        Route::post('/approvals/{stockOut}/approve', [\App\Http\Controllers\ApprovalController::class, 'approve'])
            ->name('stock-out.approve');
        Route::post('/approvals/{stockOut}/reject', [\App\Http\Controllers\ApprovalController::class, 'reject'])
            ->name('stock-out.reject');
    });

    Route::middleware('role:super-admin')->group(function () {
        Route::get('/approvals', [\App\Http\Controllers\ApprovalController::class, 'index'])
            ->name('stock-out.approval');
        Route::post('/approvals/{stockOut}/approve', [\App\Http\Controllers\ApprovalController::class, 'approve'])
            ->name('stock-out.approve');
        Route::post('/approvals/{stockOut}/reject', [\App\Http\Controllers\ApprovalController::class, 'reject'])
            ->name('stock-out.reject');

        // Route tambahan untuk reject via link email
        Route::get('/approvals/{stockOut}/reject', [\App\Http\Controllers\ApprovalController::class, 'rejectForm'])
            ->name('stock-out.reject.form');
    });

    // Supplier & Customer
    Route::resource('suppliers', SupplierController::class)->except(['show']);
    Route::resource('customers', CustomerController::class)->except(['show']);

    // Mark as returned
    Route::post('/stock-out/{stockOut}/return', [\App\Http\Controllers\StockOutController::class, 'markReturned'])
        ->name('stock-out.return')
        ->middleware('role:super-admin');

    // Laporan
    Route::get('/reports',                    [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export/pdf',         [ReportController::class, 'exportPdf'])->name('reports.pdf');
    Route::get('/reports/export/excel',       [ReportController::class, 'exportExcel'])->name('reports.excel');
    Route::post('/reports/whatsapp/send',     [ReportController::class, 'sendWhatsApp'])->name('reports.whatsapp.send');
    Route::get('/reports/whatsapp/settings',  [ReportController::class, 'whatsappSettings'])->name('reports.whatsapp.settings');
    Route::post('/reports/whatsapp/settings', [ReportController::class, 'updateWhatsappSettings'])->name('reports.whatsapp.settings.update');

    Route::middleware('role:super-admin')->group(function () {
        Route::get('/approvals', [\App\Http\Controllers\ApprovalController::class, 'index'])
            ->name('stock-out.approval');

        // POST — approve/reject dari tombol di aplikasi
        Route::post('/approvals/{stockOut}/approve', [\App\Http\Controllers\ApprovalController::class, 'approve'])
            ->name('stock-out.approve');
        Route::post('/approvals/{stockOut}/reject', [\App\Http\Controllers\ApprovalController::class, 'reject'])
            ->name('stock-out.reject');

        // GET — approve/reject via link email
        Route::get('/approvals/{stockOut}/approve-via-email', [\App\Http\Controllers\ApprovalController::class, 'approveViaEmail'])
            ->name('stock-out.approve.email')
            ->middleware('signed');
        Route::get('/approvals/{stockOut}/reject', [\App\Http\Controllers\ApprovalController::class, 'rejectForm'])
            ->name('stock-out.reject.form');
    });
});
