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

Route::middleware('auth:sanctum')->post('register', [App\Http\Controllers\AgmmController::class, 'agmmRegister']);
Route::get('account/{id}', [App\Http\Controllers\AgmmController::class, 'validateAccount'])->middleware('auth:sanctum');
Route::get('agmm-registration/{id}', [App\Http\Controllers\AgmmController::class, 'getRegistration'])->middleware('auth:sanctum');
Route::get('agmm-pre-registration/{id}', [App\Http\Controllers\AgmmController::class, 'getPreRegistration'])->middleware('auth:sanctum');
Route::get('agmm-registration/qr/{id}', [App\Http\Controllers\AgmmController::class, 'getRegistrationByQr'])
  ->middleware('auth:sanctum')
  ->name('checkRegistration');
Route::get('agmm-transportation-allowance/{id}', [App\Http\Controllers\AgmmController::class, 'getAllowance'])
  ->middleware('auth:sanctum')
  ->name('apiTranspoAllowance');
Route::get('agmm-issue-transportation-allowance/{id}', [App\Http\Controllers\AgmmController::class, 'issueAllowance'])
  ->middleware('auth:sanctum')
  ->name('apiIssueTranspoAllowance');
Route::get('agmm-registration/from-preregistration/{id}', [App\Http\Controllers\AgmmController::class, 'agmmVerifyAccountFromPreReg'])
  ->middleware('auth:sanctum')
  ->name('apiVerifyPreRegistration');
Route::get('agmm-verified-registration/{id}', [App\Http\Controllers\AgmmController::class, 'getVerifiedRegistration'])
  ->middleware('auth:sanctum')
  ->name('getVerifiedRegistration');

Route::get('fetch-members/', [App\Http\Controllers\MembershipController::class, 'getMembers']);
Route::get('fetch-mcrt/{id}', [App\Http\Controllers\PowerHouse\Warehousing\MaterialRequisitionFormController::class, 'getMcrt']);
Route::get('fetch-mst/{id}', [App\Http\Controllers\PowerHouse\Warehousing\MaterialRequisitionFormController::class, 'getMst']);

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

// Meter Management API
Route::middleware('auth:sanctum')->group(function () {
  Route::resource('meters', App\Http\Controllers\MeterController::class);
  Route::get('meters/{id}/audit-logs', [App\Http\Controllers\MeterController::class, 'getAuditLogs']);
  Route::get('meters/search', [App\Http\Controllers\MeterController::class, 'search']);
});

// Public validation endpoints (no auth required for AJAX validation)
Route::post('meters/validate-serial', [App\Http\Controllers\MeterController::class, 'validateSerialNumber']);
Route::post('meters/validate-erc-seal', [App\Http\Controllers\MeterController::class, 'validateErcSeal']);
// Route::post('/sms', [SmsController::class, 'store']);

Route::get('fetch-kwh-meter-damage-cause-types', [App\Http\Controllers\API\ChangeMeterApiController::class, 'fetchKwhMeterDamageCauses'])->middleware('auth:sanctum');
Route::post('fetch-municipalities', [App\Http\Controllers\AddressController::class, 'fetchMunicipalities']);
Route::post('fetch-barangays', [App\Http\Controllers\AddressController::class, 'fetchBarangays'])->name('fetchBarangays');

// Data endpoints for the Change Meter Request Slip page - return JSON
Route::get('/areas', [AreaController::class, 'fetchAreas']);
Route::get('/feeders', [FeederController::class, 'fetchFeeders']);
Route::get('/slips/{id}', [App\Http\Controllers\ChangeMeterRequestSlipController::class, 'fetchSlip']);
