<?php

use App\Http\Controllers\CronController;
use App\Http\Controllers\LeasingDataController;
use App\Http\Controllers\RealtyController;
use App\Http\Controllers\SuitesPricesController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/


Route::get('/cron/fetch-emails', [CronController::class, 'fetchDailyCsvEmails']);
Route::get('/cron/realty/fetch', [RealtyController::class, 'fetchAndStoreListings']);
Route::get('/cron/realty/leasing', [LeasingDataController::class, 'fetchAndStoreData']);
Route::get('/cron/suites/prices', [SuitesPricesController::class, 'fetchAndStoreData']);

