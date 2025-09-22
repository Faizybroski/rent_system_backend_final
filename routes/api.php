<?php

use App\Http\Controllers\AddressController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BrokerageController;
use App\Http\Controllers\BuildingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeasingDataController;
use App\Http\Controllers\RealtyController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\UnitController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| These routes are for API access only. Frontend will use Axios to call them.
*/

Route::post('/login', [AuthController::class, 'login']);
Route::get('/suites', [TenantController::class, 'index']);
Route::get('/addresses', [AddressController::class, 'index']);
Route::get('/units', [UnitController::class, 'index']);
Route::get('/realties', [RealtyController::class, 'index']);
Route::get('/buildings', [BuildingController::class, 'index']);
Route::get('/buildings/histories', [BuildingController::class, 'buildingHistories']);
Route::get('/leasing', [LeasingDataController::class, 'leasing']);
Route::get('/rented', [LeasingDataController::class, 'rented']);
Route::get('/dashboard/stats', [DashboardController::class, 'getStats']);
Route::get('/dashboard/days-on-market', [DashboardController::class, 'getDaysOnMarket']);
Route::get('/dashboard/portfolio-avg', [DashboardController::class, 'getPortfolioAverage']);
Route::get('/dashboard/units-leased', [DashboardController::class, 'getUnitsLeased']);
Route::get('/dashboard/above-below-rent', [DashboardController::class, 'getAboveBelowRent']);
Route::get('/dashboard/allocated-units', [DashboardController::class, 'getAllocatedUnits']);
Route::get('/dashboard/performance-dom', [DashboardController::class, 'getPerformanceDOM']);
Route::get('/dashboard/count-by-location', [DashboardController::class, 'countByLocation']);
Route::get('/dashboard/count-by-bedrooms', [DashboardController::class, 'countByBedrooms']);
Route::get('/brokerages', [BrokerageController::class, 'index']);
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::put('/user/update-profile', [AuthController::class, 'updateProfile']);
    Route::put('/user/update-password', [AuthController::class, 'updatePassword']);
});
