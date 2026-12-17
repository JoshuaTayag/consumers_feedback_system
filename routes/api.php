<?php

use App\Http\Controllers\DataManagement\AreaController;
use App\Http\Controllers\DataManagement\FeederController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});


Route::get('fetch-account/{account_no}', 'App\Http\Controllers\AccountLedgerController@fetchAccount');
Route::get('fetch-account/{type}/{value}', 'App\Http\Controllers\AccountLedgerController@fetchAccountDetails');

// Authentication API routes
Route::post('/login', [App\Http\Controllers\API\AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/logout', [App\Http\Controllers\API\AuthController::class, 'logout'])->middleware('auth:sanctum');
Route::get('/me', [App\Http\Controllers\API\AuthController::class, 'user'])->middleware('auth:sanctum');
Route::post('/refresh', [App\Http\Controllers\API\AuthController::class, 'refresh'])->middleware('auth:sanctum');

// Change Meter API routes
Route::get('/change-meter-requests', [App\Http\Controllers\API\ChangeMeterApiController::class, 'fetchChangeMeterDataPerContractor'])->middleware('auth:sanctum');
Route::post('/change-meter-requests-meter-posting', [App\Http\Controllers\API\ChangeMeterApiController::class, 'meterPosting'])->middleware('auth:sanctum');
Route::post('/change-meter-requests-transfer', [App\Http\Controllers\API\ChangeMeterApiController::class, 'transferChangeMeterRequest'])->middleware('auth:sanctum');
Route::post('/change-meter-requests-history', [App\Http\Controllers\API\ChangeMeterApiController::class, 'fetchChangeMeterRequestHistory'])->middleware('auth:sanctum');
Route::get('/change-meter-request-contractors', [App\Http\Controllers\API\ChangeMeterApiController::class, 'fetchChangeMeterRequestContractors'])->middleware('auth:sanctum');
Route::post('/change-meter-request-contractors-filtered', [App\Http\Controllers\API\ChangeMeterApiController::class, 'fetchFilteredChangeMeterRequestContractors'])->middleware('auth:sanctum');

// Route::post('/sms', [SmsController::class, 'store']);

Route::get('fetch-kwh-meter-damage-cause-types', [App\Http\Controllers\API\ChangeMeterApiController::class, 'fetchKwhMeterDamageCauses'])->middleware('auth:sanctum');
Route::post('fetch-municipalities', [App\Http\Controllers\AddressController::class, 'fetchMunicipalities']);
Route::post('fetch-barangays', [App\Http\Controllers\AddressController::class, 'fetchBarangays'])->name('fetchBarangays');

// Area/feeder lists used by the Change Meter Request Slip page - return JSON
Route::get('/areas', [AreaController::class, 'fetchAreas']);
Route::get('/feeders', [FeederController::class, 'fetchFeeders']);
