<?php

use App\Modules\Catalog\Http\Controllers\Api\V1\BrandController;
use App\Modules\Catalog\Http\Controllers\Api\V1\CategoryController;
use App\Modules\Catalog\Http\Controllers\Api\V1\ProductController;
use App\Modules\Catalog\Http\Controllers\Api\V1\ProductImportController;
use App\Modules\Catalog\Http\Controllers\Api\V1\ProductVariantController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('categories', CategoryController::class);
    Route::apiResource('brands', BrandController::class);
    Route::apiResource('products', ProductController::class);
    Route::apiResource('products.variants', ProductVariantController::class)
        ->shallow();

    Route::post('products/import', [ProductImportController::class, 'store']);
    Route::post('products/export', [ProductImportController::class, 'export']);
});
