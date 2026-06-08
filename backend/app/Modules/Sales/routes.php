<?php

use App\Modules\Sales\Http\Controllers\Api\V1\OrderController;
use App\Modules\Sales\Http\Controllers\Api\V1\PaymentController;
use App\Modules\Sales\Http\Controllers\Api\V1\PosSessionController;
use App\Modules\Sales\Http\Controllers\Api\V1\RefundController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('sessions', PosSessionController::class)->only(['index', 'store', 'show']);
    Route::post('sessions/{session}/close', [PosSessionController::class, 'close']);

    Route::get('orders', [OrderController::class, 'index']);
    Route::get('orders/{order}', [OrderController::class, 'show']);
    Route::post('orders', [OrderController::class, 'store'])->middleware('idempotent');
    Route::post('orders/{order}/void', [OrderController::class, 'void']);
    Route::get('orders/{order}/receipt', [OrderController::class, 'receipt']);

    Route::post('orders/{order}/payments', [PaymentController::class, 'store'])->middleware('idempotent');
    Route::post('orders/{order}/refunds', [RefundController::class, 'store'])->middleware('idempotent');
});
