<?php

use App\Http\Controllers\Console\ApiKeyController;
use App\Http\Controllers\Console\AuthController;
use App\Http\Controllers\Console\DashboardController;
use App\Http\Controllers\Console\ReconciliationController;
use App\Http\Controllers\Console\SettingsController;
use App\Http\Controllers\Console\ShipmentController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'create'])->name('login');
    Route::post('login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::get('shipments/{reference}', [ShipmentController::class, 'show'])->name('shipments.show');
    Route::post('shipments/{reference}/cancel', [ShipmentController::class, 'cancel'])
        ->middleware('role:shipments')
        ->name('shipments.cancel');
    Route::post('shipments/{reference}/reschedule', [ShipmentController::class, 'reschedule'])
        ->middleware('role:shipments')
        ->name('shipments.reschedule');

    Route::get('reconciliation', [ReconciliationController::class, 'index'])->name('reconciliation.index');
    Route::post('reconciliation', [ReconciliationController::class, 'store'])
        ->middleware('role:money')
        ->name('reconciliation.store');
    Route::get('reconciliation/{remittance}', [ReconciliationController::class, 'show'])->name('reconciliation.show');
    Route::post('reconciliation/{remittance}/lines/{line}/resolve', [ReconciliationController::class, 'resolve'])
        ->middleware('role:money')
        ->name('reconciliation.resolve');
    Route::get('reconciliation/{remittance}/statement.csv', [ReconciliationController::class, 'statement'])
        ->name('reconciliation.statement');

    Route::get('ledger', [SettingsController::class, 'ledger'])->name('ledger.index');
    Route::get('settings/tariffs', [SettingsController::class, 'tariffs'])->name('settings.tariffs');

    Route::get('settings/api-keys', [ApiKeyController::class, 'index'])->name('settings.api-keys');
    Route::post('settings/api-keys', [ApiKeyController::class, 'store'])
        ->middleware('role:settings')
        ->name('settings.api-keys.store');
    Route::delete('settings/api-keys/{apiKey}', [ApiKeyController::class, 'destroy'])
        ->middleware('role:settings')
        ->name('settings.api-keys.destroy');
});
