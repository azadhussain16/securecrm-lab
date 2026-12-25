<?php

namespace App\Lab\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Lab\Lab;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * SECURITY LAB (SCL-AUTHZ-07): administrative functions that only check
 * authentication, not role. Secure behaviour would require system.settings.
 */
class AdminController extends Controller
{
    public function exportUsers(Request $request)
    {
        $users = User::with(['organization', 'roles'])->orderBy('id')->get();

        return response()->streamDownload(function () use ($users) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id', 'name', 'email', 'phone', 'job_title', 'role', 'organization', 'is_active', 'last_login_at', 'last_login_ip', 'created_at']);
            foreach ($users as $u) {
                fputcsv($out, [
                    $u->id, $u->name, $u->email, $u->phone, $u->job_title, $u->primaryRole(),
                    $u->organization?->name ?? 'SYSTEM', $u->is_active ? 1 : 0,
                    $u->last_login_at?->toDateTimeString(), $u->last_login_ip, $u->created_at?->toDateTimeString(),
                ]);
            }
            fclose($out);
        }, 'securecrm-users-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function systemInfo(Request $request)
    {
        $db = config('database.connections.'.config('database.default'));

        $info = [
            'Application' => [
                'Name' => config('app.name'),
                'Environment' => app()->environment(),
                'Debug mode' => config('app.debug') ? 'enabled' : 'disabled',
                'URL' => config('app.url'),
                'Security lab mode' => Lab::mode(),
                'Base path' => base_path(),
                'Storage path' => storage_path(),
            ],
            'Runtime' => [
                'PHP version' => PHP_VERSION,
                'Laravel version' => Application::VERSION,
                'Server software' => $request->server('SERVER_SOFTWARE', 'unknown'),
                'Operating system' => PHP_OS_FAMILY.' '.php_uname('r'),
                'Memory limit' => ini_get('memory_limit'),
                'Upload max filesize' => ini_get('upload_max_filesize'),
            ],
            'Database' => [
                'Driver' => $db['driver'] ?? 'unknown',
                'Host' => $db['host'] ?? 'n/a',
                'Port' => $db['port'] ?? 'n/a',
                'Database' => $db['database'] ?? 'n/a',
                'Username' => $db['username'] ?? 'n/a',
                'Server version' => rescue(fn () => DB::selectOne('select version() as v')->v, 'unknown', false),
            ],
            'Session' => [
                'Driver' => config('session.driver'),
                'Lifetime (minutes)' => config('session.lifetime'),
                'Cookie' => config('session.cookie'),
                'HttpOnly' => config('session.http_only') ? 'true' : 'false',
                'SameSite' => config('session.same_site') ?? 'none',
            ],
        ];

        return view('lab.admin.system-info', [
            'info' => $info,
            'extensions' => collect(get_loaded_extensions())->sort()->values(),
        ]);
    }
}
