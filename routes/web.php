<?php

use App\Http\Controllers\AccountingReportController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\PrinterSettingController;
use App\Http\Controllers\RecapController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->route('login');
    }
    return redirect()->route(Auth::user()->defaultRouteName());
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:10,1')
    ->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])
    ->name('logout');
Route::get('/logout', fn () => redirect()->route('login'));

Route::middleware(['auth'])->group(function () {

    // Dashboard Laporan Omzet & Laba Kotor
    Route::middleware(['menu:dashboard'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
        Route::get('/dashboard/export', [DashboardController::class, 'exportCsv'])->name('dashboard.export');
    });

    // Layar Utama Kasir (POS) — Checkout diizinkan bagi role yang punya menu POS
    Route::middleware(['menu:pos'])->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::post('/pos/checkout', [PosController::class, 'checkout'])
            ->middleware('throttle:60,1')
            ->name('pos.checkout');
    });

    // Riwayat Transaksi Harian & Void (Void khusus CRUD roles)
    Route::middleware(['menu:transactions'])->group(function () {
        Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
        Route::post('/transactions/{transaction}/void', [TransactionController::class, 'void'])
            ->middleware('role:ADMINISTRATOR,ADMIN_UTAMA,ADMIN')
            ->name('transactions.void');
    });

    // Data Pelanggan (Lihat sesuai menu, CRUD khusus ADMINISTRATOR/ADMIN_UTAMA/ADMIN)
    Route::middleware(['menu:customers'])->group(function () {
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::middleware('role:ADMINISTRATOR,ADMIN_UTAMA,ADMIN')->group(function () {
            Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
            Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
            Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
        });
    });

    // Shift & Tutup Kasir — Operasional harian diizinkan bagi role yang punya menu shifts
    Route::middleware(['menu:shifts'])->group(function () {
        Route::get('/shift-close', [ShiftController::class, 'index'])->name('shifts.index');
        Route::post('/shift-close/open', [ShiftController::class, 'open'])->name('shifts.open');
        Route::post('/shift-close/{shift}/close', [ShiftController::class, 'close'])->name('shifts.close');
    });

    // Inventori & Restock (Lihat sesuai menu, CRUD & Restock/Opname khusus CRUD roles)
    Route::middleware(['menu:inventory'])->group(function () {
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::middleware('role:ADMINISTRATOR,ADMIN_UTAMA,ADMIN')->group(function () {
            Route::post('/inventory/restock', [InventoryController::class, 'restock'])->name('inventory.restock');
            Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
            Route::post('/inventory/opname', [InventoryController::class, 'opname'])->name('inventory.opname');
            Route::put('/inventory/{ingredient}', [InventoryController::class, 'update'])->name('inventory.update');
            Route::delete('/inventory/{ingredient}', [InventoryController::class, 'destroy'])->name('inventory.destroy');
        });
    });

    // Data Supplier (Lihat sesuai menu, CRUD khusus CRUD roles)
    Route::middleware(['menu:suppliers'])->group(function () {
        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::middleware('role:ADMINISTRATOR,ADMIN_UTAMA,ADMIN')->group(function () {
            Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
            Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
            Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');
        });
    });

    // Katalog Menu, Topping & Resep BOM (Lihat sesuai menu, semua CRUD khusus CRUD roles)
    Route::middleware(['menu:catalog'])->group(function () {
        Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
        Route::middleware('role:ADMINISTRATOR,ADMIN_UTAMA,ADMIN')->group(function () {
            Route::post('/catalog/products', [CatalogController::class, 'storeProduct'])->name('catalog.products.store');
            Route::put('/catalog/products/{product}', [CatalogController::class, 'updateProduct'])->name('catalog.products.update');
            Route::delete('/catalog/products/{product}', [CatalogController::class, 'destroyProduct'])->name('catalog.products.destroy');
            Route::post('/catalog/modifiers', [CatalogController::class, 'storeModifier'])->name('catalog.modifiers.store');
            Route::put('/catalog/modifiers/{modifier}', [CatalogController::class, 'updateModifier'])->name('catalog.modifiers.update');
            Route::delete('/catalog/modifiers/{modifier}', [CatalogController::class, 'destroyModifier'])->name('catalog.modifiers.destroy');
            Route::post('/catalog/recipes/sync', [CatalogController::class, 'syncRecipe'])->name('catalog.recipes.sync');
        });
    });

    // Pengeluaran Operasional (Lihat sesuai menu, CRUD khusus CRUD roles)
    Route::middleware(['menu:expenses'])->group(function () {
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::middleware('role:ADMINISTRATOR,ADMIN_UTAMA,ADMIN')->group(function () {
            Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
            Route::put('/expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
            Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
        });
    });

    // Rekap Harian Penjualan, Rekap Belanja & Pendapatan Bulanan
    Route::middleware(['menu:recap'])->group(function () {
        Route::get('/recap', [RecapController::class, 'index'])->name('recap.index');
        Route::middleware('role:ADMINISTRATOR,ADMIN_UTAMA,ADMIN')->group(function () {
            Route::put('/recap/purchases/{movement}', [RecapController::class, 'updatePurchase'])->name('recap.purchases.update');
            Route::delete('/recap/purchases/{movement}', [RecapController::class, 'destroyPurchase'])->name('recap.purchases.destroy');
        });
    });

    // Pusat Laporan
    Route::middleware(['menu:reports'])->group(function () {
        Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportsController::class, 'exportCsv'])->name('reports.export');
        Route::get('/reports/pdf', [ReportsController::class, 'exportPdf'])->name('reports.pdf');
    });

    // Laporan Akuntansi SAK EMKM (kunci menu terpisah: accounting)
    Route::middleware(['menu:accounting'])->group(function () {
        Route::get('/accounting-reports', [AccountingReportController::class, 'index'])->name('accounting.index');
    });

    // Pengaturan Printer Thermal & Monitor Sync Offline
    Route::middleware(['menu:printer'])->group(function () {
        Route::get('/settings/printer', [PrinterSettingController::class, 'index'])->name('settings.printer');
    });

    // Manajemen User & Pengaturan Menu per Role (khusus ADMINISTRATOR)
    Route::middleware(['role:ADMINISTRATOR', 'menu:users'])->group(function () {
        Route::get('/users/role-menus', [UserManagementController::class, 'roleMenus'])->name('users.role-menus.index');
        Route::put('/users/role-menus', [UserManagementController::class, 'updateRoleMenus'])->name('users.role-menus.update');

        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::post('/users/{id}/restore', [UserManagementController::class, 'restore'])->name('users.restore');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
    });
});
