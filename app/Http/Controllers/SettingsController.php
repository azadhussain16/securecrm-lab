<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * System-wide settings (super administrator only).
 */
class SettingsController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->can('system.settings'), 403);

        return view('settings.index', [
            'settings' => [
                'platform_name' => Setting::get('platform_name', config('app.name')),
                'default_plan' => Setting::get('default_plan', 'starter'),
                'default_max_users' => Setting::get('default_max_users', 10),
                'support_email' => Setting::get('support_email', 'support@securecrm.test'),
                'maintenance_banner' => Setting::get('maintenance_banner', ''),
                'allow_registration' => Setting::get('allow_registration', false),
            ],
            'environment' => [
                'Application environment' => app()->environment(),
                'Lab mode' => config('securecrm.lab_mode'),
                'Debug mode' => config('app.debug') ? 'enabled' : 'disabled',
                'Session lifetime' => config('session.lifetime').' minutes',
                'Session driver' => config('session.driver'),
                'Mail transport' => config('mail.default').' (no external delivery)',
                'Laravel version' => app()->version(),
                'PHP version' => PHP_VERSION,
            ],
        ]);
    }

    public function update(Request $request)
    {
        abort_unless($request->user()->can('system.settings'), 403);

        $data = $request->validate([
            'platform_name' => ['required', 'string', 'max:100'],
            'default_plan' => ['required', Rule::in(['starter', 'professional', 'enterprise'])],
            'default_max_users' => ['required', 'integer', 'min:1', 'max:1000'],
            'support_email' => ['required', 'email', 'max:150'],
            'maintenance_banner' => ['nullable', 'string', 'max:255'],
            'allow_registration' => ['sometimes', 'boolean'],
        ]);

        Setting::put('platform_name', $data['platform_name']);
        Setting::put('default_plan', $data['default_plan']);
        Setting::put('default_max_users', $data['default_max_users'], null, 'int');
        Setting::put('support_email', $data['support_email']);
        Setting::put('maintenance_banner', $data['maintenance_banner'] ?? '');
        Setting::put('allow_registration', (bool) ($data['allow_registration'] ?? false), null, 'bool');

        AuditLogger::event('settings_updated', 'System settings updated', null, ['new_values' => $data]);

        return $this->respond($request, 'System settings saved.');
    }

    public function demoReset(Request $request)
    {
        abort_unless($request->user()->can('system.reset'), 403);

        $request->validate([
            'confirmation' => ['required', 'string', 'in:RESET'],
        ], ['confirmation.in' => 'Type RESET (in capitals) to confirm.']);

        AuditLogger::event('demo_reset', 'Demo environment reset requested');

        try {
            Artisan::call('demo:reset', ['--force' => true]);
        } catch (Throwable $e) {
            Log::error('Demo reset failed', ['exception' => $e]);

            return response()->json(['message' => 'The demo reset failed. Check the application log for details.'], 500);
        }

        // The reset recreates all users; the current session is no longer valid.
        auth()->guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->respond($request, 'Demo environment has been reset. Please sign in again.', route('login'));
    }
}
