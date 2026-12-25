<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Read-only audit trail. Audit logs are not globally scoped, so tenant
 * isolation is applied explicitly here.
 */
class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user->can('audit.view'), 403);
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);

        $query = $this->scoped($request)->with(['user', 'organization']);

        if ($user->isSuperAdmin() && $request->filled('organization_id')) {
            $query->where('organization_id', (int) $request->query('organization_id'));
        }
        if ($event = $request->query('event')) {
            $query->where('event', $event);
        }
        if ($actor = $request->query('user_id')) {
            $query->where('user_id', (int) $actor);
        }
        if ($request->filled('from')) {
            $query->where('created_at', '>=', \Illuminate\Support\Carbon::parse($request->query('from'))->startOfDay());
        }
        if ($request->filled('to')) {
            $query->where('created_at', '<=', \Illuminate\Support\Carbon::parse($request->query('to'))->endOfDay());
        }
        if ($search = $request->query('q')) {
            $query->where(fn ($q) => $q->where('description', 'like', "%{$search}%")->orWhere('ip_address', 'like', "%{$search}%")->orWhere('url', 'like', "%{$search}%"));
        }

        $logs = $query->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(25)->withPath(route('audit.index'))->withQueryString();

        if ($request->ajax()) {
            return view('audit._table', compact('logs'));
        }

        return view('audit.index', [
            'logs' => $logs,
            'events' => $this->scoped($request)->distinct()->orderBy('event')->pluck('event'),
            'users' => $user->isSuperAdmin()
                ? User::orderBy('name')->get(['id', 'name'])
                : User::inOrganization($user->organization_id)->orderBy('name')->get(['id', 'name']),
            'organizations' => $user->isSuperAdmin() ? Organization::orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }

    public function show(Request $request, AuditLog $auditLog)
    {
        $user = $request->user();
        abort_unless($user->can('audit.view'), 403);
        abort_unless($user->isSuperAdmin() || ($auditLog->organization_id !== null && $auditLog->organization_id === $user->organization_id), 404);

        $auditLog->load(['user', 'organization']);

        $old = $auditLog->old_values ?? [];
        $new = $auditLog->new_values ?? [];
        $fields = collect(array_keys($old))->merge(array_keys($new))->unique()->values();

        return view('audit.show', ['log' => $auditLog, 'fields' => $fields, 'old' => $old, 'new' => $new]);
    }

    protected function scoped(Request $request)
    {
        $user = $request->user();

        return AuditLog::query()->when(! $user->isSuperAdmin(), fn ($q) => $q->where('organization_id', $user->organization_id));
    }
}
