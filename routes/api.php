<?php

use App\Http\Controllers\Api\V1\CarrierWebhookController;
use App\Http\Controllers\Api\V1\QuoteController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\SettlementController;
use App\Http\Controllers\Api\V1\ShipmentController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('webhooks/carriers/{carrier:code}', CarrierWebhookController::class)
        ->middleware('throttle:webhooks')
        ->name('api.webhooks.carrier');

    Route::middleware(['api.key:shipments:read', 'throttle:api'])->group(function () {
        Route::get('shipments', [ShipmentController::class, 'index'])->name('api.shipments.index');
        Route::get('shipments/{reference}', [ShipmentController::class, 'show'])->name('api.shipments.show');
    });

    Route::middleware(['api.key:shipments:write', 'throttle:api'])->group(function () {
        Route::post('quotes', QuoteController::class)->name('api.quotes.store');
        Route::post('shipments', [ShipmentController::class, 'store'])->name('api.shipments.store');
        Route::post('shipments/{reference}/cancel', [ShipmentController::class, 'cancel'])->name('api.shipments.cancel');
        Route::post('shipments/{reference}/reschedule', [ShipmentController::class, 'reschedule'])->name('api.shipments.reschedule');
    });

    Route::middleware(['api.key:settlements:read', 'throttle:api'])->group(function () {
        Route::get('settlements', [SettlementController::class, 'index'])->name('api.settlements.index');
        Route::get('settlements/{reference}', [SettlementController::class, 'show'])->name('api.settlements.show');
    });

    Route::middleware(['api.key:reports:read', 'throttle:api'])->group(function () {
        Route::get('reports/daily', [ReportController::class, 'daily'])->name('api.reports.daily');
        Route::get('ledger/accounts', [ReportController::class, 'accounts'])->name('api.ledger.accounts');
    });
});
