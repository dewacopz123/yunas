<?php

use App\Http\Controllers\AdmsController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\GeneralLedgerController;
use App\Http\Controllers\JournalProfitSharingController;
use App\Http\Controllers\KpiController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\SaleController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('home'))->name('home');

// Autentikasi Internal (TB_M_USERS)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Portal Pelanggan Terpisah (TB_M_CUSTOMERS)
Route::prefix('portal')->name('portal.')->group(function () {
    Route::get('/login', [CustomerPortalController::class, 'showLogin'])->name('login');
    Route::post('/login', [CustomerPortalController::class, 'login'])->name('login.post');
    Route::post('/logout', [CustomerPortalController::class, 'logout'])->name('logout');

    Route::middleware('customer.auth')->group(function () {
        Route::get('/', [CustomerPortalController::class, 'index'])->name('index');
        Route::post('/sales/{sale}/photos', [CustomerPortalController::class, 'selectPhoto'])->name('photos.store');
        Route::post('/sales/{sale}/addons', [CustomerPortalController::class, 'requestAddon'])->name('addons.store');
    });
});

// Rute Internal (Wajib Login TB_M_USERS + Middleware 5 Peran SOTK)
Route::middleware('role')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Pelanggan & Sales
    Route::middleware('role:pemilik,manajer,keuangan')->group(function () {
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    });
    Route::middleware('role:manajer,keuangan')->group(function () {
        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');
    });

    Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
    Route::post('/sales/{sale}/drive-raw', [SaleController::class, 'updateDriveRaw'])
        ->middleware('role:fotografer')
        ->name('sales.drive-raw');
    Route::post('/sales/{sale}/drive-result', [SaleController::class, 'updateDriveResult'])
        ->middleware('role:editor')
        ->name('sales.drive-result');
    Route::middleware('role:keuangan')->group(function () {
        Route::post('/sales/{sale}/payments', [SaleController::class, 'storePayment'])->name('sales.payments.store');
        Route::post('/payments/{payment}/void', [SaleController::class, 'voidPayment'])->name('payments.void');
        Route::post('/sales/{sale}/cancel', [SaleController::class, 'cancel'])->name('sales.cancel');
        Route::post('/addons/{addon}/review', [SaleController::class, 'reviewAddon'])->name('addons.review');
    });

    // Expense
    Route::middleware('role:pemilik,manajer,keuangan')->group(function () {
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    });
    Route::middleware('role:manajer,keuangan')->group(function () {
        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::post('/expenses/{expense}/copy-previous', [ExpenseController::class, 'copyPrevious'])->name('expenses.copy');
        Route::post('/expense-items/{item}/toggle-verify', [ExpenseController::class, 'toggleItemVerification'])->name('expense-items.toggle');
        Route::post('/expenses/{expense}/verify', [ExpenseController::class, 'verify'])->name('expenses.verify');
    });
    Route::post('/expenses/{expense}/pay', [ExpenseController::class, 'pay'])
        ->middleware('role:keuangan')
        ->name('expenses.pay');

    // Aset & Depresiasi
    Route::get('/assets', [AssetController::class, 'index'])->name('assets.index');
    Route::middleware('role:manajer,fotografer,editor')->group(function () {
        Route::post('/assets', [AssetController::class, 'store'])->name('assets.store');
        Route::post('/assets/{asset}/status', [AssetController::class, 'updateStatus'])->name('assets.status');
    });
    Route::middleware('role:pemilik')->group(function () {
        Route::post('/assets/{asset}/approve', [AssetController::class, 'approve'])->name('assets.approve');
        Route::post('/assets/{asset}/reject', [AssetController::class, 'reject'])->name('assets.reject');
    });
    Route::post('/assets/{asset}/depreciate', [AssetController::class, 'depreciate'])
        ->middleware('role:keuangan')
        ->name('assets.depreciate');

    // Catatan Kas Otomatis, Ringkasan Pos, Untung & Rugi, dan Bagi Hasil 80:20 (Mode Sederhana Non-Akuntansi)
    Route::middleware('role:pemilik,manajer,keuangan')->group(function () {
        Route::get('/journals', [JournalProfitSharingController::class, 'journalsIndex'])->name('journals.index');
        Route::get('/cashbook', [JournalProfitSharingController::class, 'journalsIndex'])->name('cashbook.index');
        Route::get('/ledger', [GeneralLedgerController::class, 'index'])->name('ledger.index');
        Route::get('/ringkasan-kas', [GeneralLedgerController::class, 'index'])->name('ringkasan-kas.index');
        Route::get('/reports', [GeneralLedgerController::class, 'reports'])->name('reports.index');
        Route::get('/untung-rugi', [GeneralLedgerController::class, 'reports'])->name('untung-rugi.index');
        Route::get('/profit-sharing', [JournalProfitSharingController::class, 'profitSharingIndex'])->name('profit-sharing.index');
        Route::get('/profit-sharing/{profitSharing}/bap', [JournalProfitSharingController::class, 'printBap'])->name('profit-sharing.bap');
    });
    Route::middleware('role:keuangan')->group(function () {
        Route::get('/ledger/export', [GeneralLedgerController::class, 'export'])->name('ledger.export');
        Route::post('/profit-sharing/calculate', [JournalProfitSharingController::class, 'calculateProfitSharing'])->name('profit-sharing.calculate');
        Route::get('/profit-sharing/{periodMonth}/export', [JournalProfitSharingController::class, 'exportExcel'])->name('profit-sharing.export');
    });
    Route::middleware('role:pemilik')->group(function () {
        Route::post('/journals/{journal}/reverse', [JournalProfitSharingController::class, 'reverseJournal'])->name('journals.reverse');
        Route::post('/profit-sharing/{profitSharing}/finalize', [JournalProfitSharingController::class, 'finalizeBap'])->name('profit-sharing.finalize');
    });

    // Presensi ADMS & KPI
    Route::middleware('role:pemilik,manajer,keuangan')->group(function () {
        Route::get('/attendances', [AdmsController::class, 'index'])->name('attendances.index');
    });
    Route::post('/attendances/manual-retry', [AdmsController::class, 'manualRetry'])
        ->middleware('role:keuangan')
        ->name('attendances.manual-retry');

    Route::get('/kpi', [KpiController::class, 'index'])->name('kpi.index');
    Route::middleware('role:pemilik,manajer')->group(function () {
        Route::post('/kpi/tasks', [KpiController::class, 'storeTask'])->name('kpi.tasks.store');
        Route::post('/kpi/tasks/{task}/verify', [KpiController::class, 'verifyTask'])->name('kpi.tasks.verify');
        Route::post('/kpi/evaluate', [KpiController::class, 'evaluate'])->name('kpi.evaluate');
    });
    Route::post('/kpi/{kpi}/objection', [KpiController::class, 'submitObjection'])
        ->middleware('role:fotografer,editor')
        ->name('kpi.objection');

    // Payroll
    Route::get('/payrolls', [PayrollController::class, 'index'])->name('payrolls.index');
    Route::post('/payrolls/calculate', [PayrollController::class, 'calculate'])
        ->middleware('role:keuangan')
        ->name('payrolls.calculate');
    Route::post('/payrolls/{payroll}/approve', [PayrollController::class, 'approve'])
        ->middleware('role:pemilik')
        ->name('payrolls.approve');
    Route::post('/payrolls/{payroll}/pay', [PayrollController::class, 'pay'])
        ->middleware('role:pemilik,keuangan')
        ->name('payrolls.pay');
});
