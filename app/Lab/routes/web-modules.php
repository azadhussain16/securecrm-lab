<?php

/*
|--------------------------------------------------------------------------
| SECURITY LAB – intentionally vulnerable web module routes
|--------------------------------------------------------------------------
| Loaded by the LabServiceProvider ONLY when LAB_MODE=vulnerable, after
| routes/web.php, inside the 'web' middleware group. Routes that reuse a
| secure URI (identical URI incl. parameter names) replace the secure handler. See VulnerabilityRegistry for IDs.
*/

use App\Lab\Http\Controllers\Modules\LabClientController;
use App\Lab\Http\Controllers\Modules\LabDocumentController;
use App\Lab\Http\Controllers\Modules\LabLeadController;
use App\Lab\Http\Controllers\Modules\LabOpportunityController;
use App\Lab\Http\Controllers\Modules\LabTaskController;
use App\Lab\Services\MockMetadataService;
use Illuminate\Support\Facades\Route;

// SCL-ADD-02 target: internal-only mock metadata service (answers loopback only).
Route::get('/_internal/metadata/{path?}', MockMetadataService::class)->where('path', '.*')->name('lab.internal.metadata');

// SCL-FILE-03: unauthenticated, predictable document URLs.
Route::get('/files/{id}/{name?}', [LabDocumentController::class, 'serve'])->whereNumber('id')->name('lab.files.serve');

Route::middleware(['auth', 'active'])->group(function () {
    // Clients
    Route::get('/clients/lookup', [LabClientController::class, 'lookup'])->name('lab.clients.lookup');          // SCL-INJ-01
    Route::get('/clients/export', [LabClientController::class, 'export'])->name('lab.clients.export');          // SCL-AUTHZ-06
    Route::get('/clients/{id}/print', [LabClientController::class, 'print'])->whereNumber('id')->name('clients.print'); // SCL-AUTHZ-01
    Route::post('/clients/{client}/notes', [LabClientController::class, 'note'])->name('clients.notes.store'); // SCL-INJ-03
    Route::post('/clients/{client}/transfer', [LabClientController::class, 'transfer'])->name('clients.transfer'); // SCL-BL-01
    Route::post('/clients/{id}/website-preview', [LabClientController::class, 'websitePreview'])->whereNumber('id')->name('clients.website-preview'); // SCL-ADD-02

    // Tasks – SCL-AUTHZ-05 / SCL-CSRF-02
    Route::get('/tasks/{id}/complete', [LabTaskController::class, 'complete'])->whereNumber('id')->name('tasks.complete');

    // Opportunities
    Route::post('/opportunities/{opportunity}/stage', [LabOpportunityController::class, 'stage'])->name('opportunities.stage');       // SCL-BL-02
    Route::post('/opportunities/{opportunity}/approve', [LabOpportunityController::class, 'approve'])->name('opportunities.approve'); // SCL-BL-03
    Route::put('/opportunities/{opportunity}', [LabOpportunityController::class, 'update'])->name('opportunities.update');           // SCL-BL-05

    // Leads – SCL-BL-04
    Route::post('/leads/{lead}/status', [LabLeadController::class, 'status'])->name('leads.status');

    // Documents – SCL-FILE-01 / 02 / 04
    Route::post('/documents/quick-upload', [LabDocumentController::class, 'quickUpload'])->name('documents.quick-upload');
});
