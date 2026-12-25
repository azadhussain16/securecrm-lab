<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OpportunityController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\UserController;
use App\Services\DemoAccounts;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Secure baseline web routes
|--------------------------------------------------------------------------
| Intentionally vulnerable routes live in app/Lab/routes and are only
| registered when LAB_MODE=vulnerable.
*/

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:20,1');
    Route::get('/demo-accounts', fn () => view('auth.demo-accounts', ['accounts' => DemoAccounts::all()]))->name('demo-accounts');
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', [SearchController::class, 'index'])->name('search');

    // Profile
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');

    // Organizations (super administrator)
    Route::resource('organizations', OrganizationController::class)->except(['create', 'edit']);
    Route::post('/organizations/{organization}/status', [OrganizationController::class, 'status'])->name('organizations.status');

    // Own organization (organization administrator)
    Route::get('/organization', [OrganizationController::class, 'profile'])->name('organization.profile');
    Route::put('/organization', [OrganizationController::class, 'updateProfile'])->name('organization.update');

    // Users & teams
    Route::resource('users', UserController::class)->except(['create', 'edit']);
    Route::post('/users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
    Route::resource('teams', TeamController::class)->except(['create', 'edit']);
    Route::post('/teams/{team}/members', [TeamController::class, 'addMember'])->name('teams.members.store');
    Route::delete('/teams/{team}/members/{user}', [TeamController::class, 'removeMember'])->name('teams.members.destroy');

    // Clients & contacts
    Route::resource('clients', ClientController::class)->except(['create', 'edit'])->where(['client' => '[0-9]+']);
    Route::post('/clients/{client}/transfer', [ClientController::class, 'transfer'])->name('clients.transfer');
    Route::post('/clients/{client}/notes', [ClientController::class, 'note'])->name('clients.notes.store');
    Route::post('/clients/{client}/contacts', [ContactController::class, 'store'])->name('clients.contacts.store');
    Route::put('/contacts/{contact}', [ContactController::class, 'update'])->name('contacts.update');
    Route::delete('/contacts/{contact}', [ContactController::class, 'destroy'])->name('contacts.destroy');

    // Leads
    Route::resource('leads', LeadController::class)->except(['create', 'edit']);
    Route::post('/leads/{lead}/status', [LeadController::class, 'status'])->name('leads.status');
    Route::post('/leads/{lead}/assign', [LeadController::class, 'assign'])->name('leads.assign');
    Route::post('/leads/{lead}/convert', [LeadController::class, 'convert'])->name('leads.convert');

    // Opportunities
    Route::resource('opportunities', OpportunityController::class)->except(['create', 'edit']);
    Route::post('/opportunities/{opportunity}/stage', [OpportunityController::class, 'stage'])->name('opportunities.stage');
    Route::post('/opportunities/{opportunity}/request-approval', [OpportunityController::class, 'requestApproval'])->name('opportunities.request-approval');
    Route::post('/opportunities/{opportunity}/approve', [OpportunityController::class, 'approve'])->name('opportunities.approve');
    Route::post('/opportunities/{opportunity}/reject', [OpportunityController::class, 'reject'])->name('opportunities.reject');

    // Support tickets
    Route::resource('tickets', SupportTicketController::class)->except(['create', 'edit', 'destroy'])->parameters(['tickets' => 'ticket']);
    Route::post('/tickets/{ticket}/notes', [SupportTicketController::class, 'note'])->name('tickets.notes.store');

    // Tasks & activities
    Route::resource('tasks', TaskController::class)->except(['create', 'edit']);
    Route::post('/tasks/{task}/status', [TaskController::class, 'status'])->name('tasks.status');
    Route::post('/tasks/{task}/comments', [TaskController::class, 'comment'])->name('tasks.comments.store');
    Route::get('/activities', [ActivityController::class, 'index'])->name('activities.index');
    Route::post('/activities', [ActivityController::class, 'store'])->name('activities.store');

    // Documents
    Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
    Route::get('/documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
    Route::put('/documents/{document}', [DocumentController::class, 'update'])->name('documents.update');
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

    // Reports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/{type}', [ReportController::class, 'show'])->whereIn('type', ReportController::TYPES)->name('reports.show');
    Route::get('/reports/{type}/export', [ReportController::class, 'export'])->whereIn('type', ReportController::TYPES)->name('reports.export');

    // Audit logs
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
    Route::get('/audit-logs/{auditLog}', [AuditLogController::class, 'show'])->name('audit.show');

    // System settings (super administrator)
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/demo-reset', [SettingsController::class, 'demoReset'])->name('settings.demo-reset');
});
