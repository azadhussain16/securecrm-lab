<?php

/*
|--------------------------------------------------------------------------
| SECURITY LAB – core web routes (vulnerable mode only)
|--------------------------------------------------------------------------
| Loaded by App\Lab\Providers\LabServiceProvider after routes/web.php.
| Routes with the same verb + URI as a secure route replace it.
*/

use App\Lab\Http\Controllers\AdminController;
use App\Lab\Http\Controllers\ArtifactController;
use App\Lab\Http\Controllers\Auth\LoginController;
use App\Lab\Http\Controllers\Auth\PasswordResetController;
use App\Lab\Http\Controllers\HelpCenterController;
use App\Lab\Http\Controllers\ProfileController;
use App\Lab\Http\Controllers\RedirectController;
use App\Lab\Http\Controllers\RegistryController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    // SCL-AUTH-02 / 03 / 05, SCL-ADD-01, SCL-ADD-03 (no throttle middleware on purpose)
    Route::post('/login', [LoginController::class, 'login']);

    // SCL-AUTH-04
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::middleware(['auth', 'active'])->group(function () {
    // SCL-AUTH-06
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // SCL-AUTHZ-04 + SCL-CSRF-01
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update')
        ->withoutMiddleware(PreventRequestForgery::class);
    // SCL-AUTH-01
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');

    // SCL-AUTHZ-07
    Route::get('/admin/users/export', [AdminController::class, 'exportUsers'])->name('lab.admin.users-export');
    Route::get('/admin/system-info', [AdminController::class, 'systemInfo'])->name('lab.admin.system-info');

    // SCL-INJ-04, SCL-INJ-05, SCL-DEP-01
    Route::get('/help', [HelpCenterController::class, 'index'])->name('help.index');
    Route::get('/help/articles', [HelpCenterController::class, 'articles'])->name('help.articles');

    // Developer-only registry (super administrators; 404 for everyone else)
    Route::get('/_lab/registry', [RegistryController::class, 'index'])->name('lab.registry');
});

// SCL-ADD-01
Route::get('/out', [RedirectController::class, 'out'])->name('lab.out');

// SCL-CFG-04
Route::get('/backup/{file}', [ArtifactController::class, 'backup'])->where('file', '[A-Za-z0-9._-]+');
Route::get('/.env.bak', [ArtifactController::class, 'envBackup']);
Route::get('/test.php', [ArtifactController::class, 'testPage']);

// SCL-CFG-05
Route::get('/uploads', [ArtifactController::class, 'uploadsIndex']);
Route::get('/uploads/{file}', [ArtifactController::class, 'uploadsFile'])->where('file', '[A-Za-z0-9._-]+');
