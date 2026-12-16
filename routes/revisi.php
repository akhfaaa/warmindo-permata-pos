<?php

use App\Http\Controllers\AccountingReportController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::resource('customers', CustomerController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('suppliers', SupplierController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('accounting-reports', [AccountingReportController::class, 'index'])
        ->middleware('menu:reports')
        ->name('accounting.index');
});
