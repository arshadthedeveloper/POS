<?php

use App\Modules\Identity\Http\Controllers\Api\V1\AuthController;
use App\Modules\Identity\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::post('auth/login', [AuthController::class, 'login']);
Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('auth/reset-password', [AuthController::class, 'resetPassword']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::post('auth/2fa/enable', [AuthController::class, 'enable2fa']);
    Route::post('auth/2fa/verify', [AuthController::class, 'verify2fa']);

    Route::apiResource('users', UserController::class);
});
