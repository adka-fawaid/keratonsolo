<?php

use App\Http\Controllers\AdminSalesController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CashierManagementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinancialSettingsController;
use App\Http\Controllers\OperationalCostController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\TicketReceiptController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:admin'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/dashboard/live', [DashboardController::class, 'live'])->name('dashboard.live');
    Route::get('/dashboard/export', [DashboardController::class, 'export'])->name('dashboard.export');
    Route::get('/transaksi', [AdminSalesController::class, 'index'])->name('admin.sales.index');
    Route::patch('/transaksi/{sale}/void', [AdminSalesController::class, 'void'])->name('admin.sales.void');
    Route::get('/laporan/{type}', [ReportController::class, 'index'])->whereIn('type', ['penjualan', 'sinuhun', 'sasono', 'kgph'])->name('reports.index');
    Route::get('/laporan/{type}/export', [ReportController::class, 'export'])->whereIn('type', ['penjualan', 'sinuhun', 'sasono', 'kgph'])->name('reports.export');
    Route::get('/pengaturan/tarif', [FinancialSettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/pengaturan/tarif', [FinancialSettingsController::class, 'update'])->name('settings.update');
    Route::get('/pengguna/kasir', [CashierManagementController::class, 'index'])->name('cashiers.index');
    Route::post('/pengguna/kasir', [CashierManagementController::class, 'store'])->name('cashiers.store');
    Route::patch('/pengguna/kasir/{user}/status', [CashierManagementController::class, 'toggle'])->name('cashiers.toggle');
    Route::get('/biaya-operasional', [OperationalCostController::class, 'index'])->name('costs.index');
    Route::post('/biaya-operasional', [OperationalCostController::class, 'store'])->name('costs.store');
    Route::get('/audit', [AuditLogController::class, 'index'])->name('audit.index');
});

Route::prefix('kasir')->name('cashier.')->middleware(['auth', 'role:cashier'])->group(function (): void {
    Route::get('/transaksi', [SaleController::class, 'index'])->name('sales.index');
    Route::get('/transaksi/tambah', [SaleController::class, 'create'])->name('sales.create');
    Route::post('/transaksi', [SaleController::class, 'store'])->name('sales.store');
    Route::get('/transaksi/{sale}/tiket', [TicketReceiptController::class, 'show'])->name('sales.receipt');
    Route::get('/transaksi/{sale}/ubah', [SaleController::class, 'edit'])->name('sales.edit');
    Route::put('/transaksi/{sale}', [SaleController::class, 'update'])->name('sales.update');
});
