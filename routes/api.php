<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ClientController;
use App\Http\Controllers\Api\V1\DocumentController;
use App\Http\Controllers\Api\V1\LeadController;
use App\Http\Controllers\Api\V1\OpportunityController;
use App\Http\Controllers\Api\V1\OrganizationController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\TaskController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Secure baseline REST API (v1)
|--------------------------------------------------------------------------
| Sanctum bearer tokens, policy-based authorization, tenant isolation via
| the TenantScope and explicit input whitelists. Intentionally vulnerable
| API endpoints live in app/Lab/routes and are only registered when
| LAB_MODE=vulnerable.
*/

Route::prefix('v1')->name('api.v1.')->middleware(ForceJsonResponse::class)->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('auth.login');

    Route::middleware(['auth:sanctum', 'active', 'throttle:60,1'])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');

        Route::apiResource('users', UserController::class);

        Route::get('/organization', [OrganizationController::class, 'current'])->name('organization.current');
        Route::get('/organizations', [OrganizationController::class, 'index'])->name('organizations.index');
        Route::get('/organizations/{organization}', [OrganizationController::class, 'show'])->name('organizations.show');

        Route::apiResource('clients', ClientController::class);
        Route::apiResource('leads', LeadController::class);
        Route::apiResource('opportunities', OpportunityController::class);
        Route::apiResource('tasks', TaskController::class);

        Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
        Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
        Route::get('/documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
        Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
        Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

        Route::get('/reports/summary', [ReportController::class, 'summary'])->name('reports.summary');
    });
});
