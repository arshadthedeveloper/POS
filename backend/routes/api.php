<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1 routes
|--------------------------------------------------------------------------
|
| All v1 routes are mounted from each module's routes.php. Tenant resolution
| and idempotency middleware are applied at the group level.
|
*/

Route::prefix('v1')
    ->middleware(['api', 'tenant', 'audit'])
    ->group(function () {
        require base_path('app/Modules/Identity/routes.php');
        require base_path('app/Modules/Tenancy/routes.php');
        require base_path('app/Modules/Billing/routes.php');
        require base_path('app/Modules/Catalog/routes.php');
        require base_path('app/Modules/Inventory/routes.php');
        require base_path('app/Modules/Sales/routes.php');
        require base_path('app/Modules/Customers/routes.php');
        require base_path('app/Modules/Employees/routes.php');
        require base_path('app/Modules/Restaurant/routes.php');
        require base_path('app/Modules/Retail/routes.php');
        require base_path('app/Modules/Website/routes.php');
        require base_path('app/Modules/Marketing/routes.php');
        require base_path('app/Modules/Reporting/routes.php');
        require base_path('app/Modules/Notifications/routes.php');
    });

/*
|--------------------------------------------------------------------------
| Super-admin (no tenant context)
|--------------------------------------------------------------------------
*/
Route::prefix('v1/admin')
    ->middleware(['api', 'auth:super_admin'])
    ->group(function () {
        require base_path('app/Modules/Admin/routes.php');
    });

/*
|--------------------------------------------------------------------------
| Public storefront (no auth, tenant from host)
|--------------------------------------------------------------------------
*/
Route::prefix('v1/public')
    ->middleware(['api', 'tenant'])
    ->group(function () {
        Route::get('catalog', [\App\Modules\Catalog\Http\Controllers\Api\V1\PublicCatalogController::class, 'index']);
        Route::get('qr/order/{token}', [\App\Modules\Restaurant\Http\Controllers\Api\V1\QrOrderController::class, 'show']);
        Route::post('qr/order/{token}', [\App\Modules\Restaurant\Http\Controllers\Api\V1\QrOrderController::class, 'place']);
    });
