<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\UsersController;
use App\Http\Controllers\API\RolesController;
use App\Http\Controllers\API\MenusController;
use App\Http\Controllers\API\AreasController;
use App\Http\Controllers\API\ServiceAccountsController;
use App\Http\Controllers\API\SchedulesController;
use App\Http\Controllers\API\CollectorAssignmentsController;
use App\Http\Controllers\API\WastesController;
use App\Http\Controllers\API\PocketSizesController;
use App\Http\Controllers\API\WastePricingsController;
use App\Http\Controllers\API\WasteDeliveriesController;
use App\Http\Controllers\API\WasteDeliveryItemsController;
use App\Http\Controllers\API\WasteCollectionsController;
use App\Http\Controllers\API\GarbageDumpsController;
use App\Http\Controllers\API\WasteCarriesController;
use App\Http\Controllers\API\InvoicesController;
use App\Http\Controllers\API\PaymentsController;
use App\Http\Controllers\API\ComplaintsController;
use App\Http\Controllers\API\ArticlesController;
use App\Http\Controllers\API\AuditLogsController;
use App\Http\Controllers\API\Mobile\AreasController as MobileAreasController;
use App\Http\Controllers\API\Mobile\DashboardController as MobileDashboardController;
use App\Http\Controllers\API\Mobile\ServiceAccountsController as MobileServiceAccountsController;
use App\Http\Controllers\API\Mobile\AppSettingsController as MobileAppSettingsController;

Route::prefix('v1')->group(function () {
    // Auth
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::middleware('auth:api')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::prefix('mobile')->group(function () {
            Route::get('/dashboard', MobileDashboardController::class);
            Route::get('/areas', [MobileAreasController::class, 'index']);
            Route::get('/settings', MobileAppSettingsController::class);
            Route::apiResource('service-accounts', MobileServiceAccountsController::class)
                ->parameters(['service-accounts' => 'id']);
        });

        // Resourceful CRUD
        Route::apiResource('users', UsersController::class)->parameters(['users' => 'id']);
        Route::apiResource('roles', RolesController::class)->parameters(['roles' => 'id']);
        Route::apiResource('menus', MenusController::class)->parameters(['menus' => 'id']);

        Route::apiResource('areas', AreasController::class)->parameters(['areas' => 'id']);
        Route::apiResource('service-accounts', ServiceAccountsController::class)->parameters(['service-accounts' => 'id']);
        Route::apiResource('schedules', SchedulesController::class)->parameters(['schedules' => 'id']);
        Route::apiResource('collector-assignments', CollectorAssignmentsController::class)->parameters(['collector-assignments' => 'id']);
        Route::apiResource('wastes', WastesController::class)->parameters(['wastes' => 'id']);
        Route::apiResource('pocket-sizes', PocketSizesController::class)->parameters(['pocket-sizes' => 'id']);
        Route::apiResource('waste-pricings', WastePricingsController::class)->parameters(['waste-pricings' => 'id']);
        Route::apiResource('waste-deliveries', WasteDeliveriesController::class)->parameters(['waste-deliveries' => 'id']);
        Route::apiResource('waste-delivery-items', WasteDeliveryItemsController::class)->parameters(['waste-delivery-items' => 'id']);
        Route::apiResource('waste-collections', WasteCollectionsController::class)->parameters(['waste-collections' => 'id']);
        Route::apiResource('garbage-dumps', GarbageDumpsController::class)->parameters(['garbage-dumps' => 'id']);
        Route::apiResource('waste-carries', WasteCarriesController::class)->parameters(['waste-carries' => 'id']);
        Route::apiResource('invoices', InvoicesController::class)->parameters(['invoices' => 'id']);
        Route::apiResource('payments', PaymentsController::class)->parameters(['payments' => 'id']);
        Route::apiResource('complaints', ComplaintsController::class)->parameters(['complaints' => 'id']);
        Route::apiResource('articles', ArticlesController::class)->parameters(['articles' => 'id']);
        Route::apiResource('audit-logs', AuditLogsController::class)->only(['index','show'])->parameters(['audit-logs' => 'id']);
    });
});
