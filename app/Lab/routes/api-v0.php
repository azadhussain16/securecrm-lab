<?php

/*
|--------------------------------------------------------------------------
| SECURITY LAB – legacy API v0 (intentionally vulnerable)
|--------------------------------------------------------------------------
| Loaded by the LabServiceProvider ONLY when LAB_MODE=vulnerable, under the
| 'api' prefix and middleware group, so paths are /api/v0/...
| No throttling is applied anywhere in this file (SCL-API-05) and nothing
| here writes to the audit log (SCL-ADD-03).
*/

use App\Lab\Http\Controllers\Api\V0\AuthController;
use App\Lab\Http\Controllers\Api\V0\ClientController;
use App\Lab\Http\Controllers\Api\V0\OpportunityController;
use App\Lab\Http\Controllers\Api\V0\UserController;
use App\Lab\Http\Middleware\LegacyApiCors;
use Illuminate\Support\Facades\Route;

Route::prefix('v0')->middleware(LegacyApiCors::class)->group(function () {
    // Public (SCL-API-01)
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::get('/stats', [AuthController::class, 'stats']);
    Route::get('/users/check', [AuthController::class, 'check']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/clients', [ClientController::class, 'index']);
        Route::any('/clients/{id}', [ClientController::class, 'handle'])->whereNumber('id');

        Route::get('/opportunities/{id}', [OpportunityController::class, 'show'])->whereNumber('id');
        Route::patch('/opportunities/{id}', [OpportunityController::class, 'update'])->whereNumber('id');

        Route::post('/users', [UserController::class, 'store']);
        Route::get('/users/{id}', [UserController::class, 'show'])->whereNumber('id');
        Route::patch('/users/{id}', [UserController::class, 'update'])->whereNumber('id');
        Route::delete('/users/{id}', [UserController::class, 'destroy'])->whereNumber('id');
    });
});
