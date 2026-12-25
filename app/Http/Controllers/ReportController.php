<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public const TYPES = ['clients', 'leads', 'sales', 'activity', 'organizations'];

    public const META = [
        'clients' => ['Client report', 'Client base by status, tier, industry and account manager.', 'bi-building', 'primary'],
        'leads' => ['Lead report', 'Lead volume, sources and conversion by assignee.', 'bi-funnel', 'info'],
        'sales' => ['Sales report', 'Pipeline, closed-won revenue and win rates by owner.', 'bi-graph-up-arrow', 'success'],
        'activity' => ['User activity report', 'Logins and record changes per user from the audit trail.', 'bi-person-lines-fill', 'warning'],
        'organizations' => ['Organization report', 'System-wide tenant statistics.', 'bi-buildings', 'dark'],
    ];

    protected const PALETTE = ['#3b5bdb', '#16a34a', '#0891b2', '#d97706', '#dc2626', '#7048e8', '#64748b', '#0f172a'];

    public function index(Request $request)
    {
        abort_unless($request->user()->can('reports.view'), 403);

        $reports = collect(self::TYPES)
            ->filter(fn ($type) => $this->canView($request->user(), $type))
            ->mapWithKeys(fn ($type) => [$type => self::META[$type]]);

        return view('reports.index', compact('reports'));
    }

    public function show(Request $request, string $type)
    {
        $this->authorizeReport($request, $type);
        [$from, $to] = $this->range($request);

        return view('reports.show', [
            'type' => $type,
            'meta' => self::META[$type],
            'from' => $from,
            'to' => $to,
            'report' => $this->build($request->user(), $type, $from, $to),
        ]);
    }

    public function export(Request $request, string $type): StreamedResponse
    {
        $this->authorizeReport($request, $type);
        abort_unless($request->user()->can('reports.export'), 403, 'You are not authorised to export reports.');
        [$from, $to] = $this->range($request);

        $report = $this->build($request->user(), $type, $from, $to);
        $filename = "securecrm-{$type}-report-{$from->format('Ymd')}-{$to->format('Ymd')}.csv";

        \App\Services\AuditLogger::event('exported', "Exported {$type} report ({$from->toDateString()} – {$to->toDateString()})");

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fputcsv($out, array_map([$this, 'csvCell'], $report['columns']));
            foreach ($report['rows'] as $row) {
                fputcsv($out, array_map([$this, 'csvCell'], array_values($row)));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff']);
    }

    /** Neutralise spreadsheet formula injection (=, +, -, @, tab, CR). */
    public function csvCell(mixed $value): string
    {
        $value = (string) $value;
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) && ! is_numeric($value)) {
            return "'".$value;
        }

        return $value;
    }

    protected function authorizeReport(Request $request, string $type): void
    {
        abort_unless(in_array($type, self::TYPES, true), 404);
        abort_unless($this->canView($request->user(), $type), 403, 'You are not authorised to view this report.');
    }

    protected function canView(User $user, string $type): bool
    {
        if (! $user->can('reports.view')) {
            return false;
        }

        return match ($type) {
            'organizations' => $user->can('organizations.manage'),
            'activity' => $user->can('reports.organization') || $user->can('audit.view'),
            default => true,
        };
    }

    /** @return array{0: Carbon, 1: Carbon} */
    protected function range(Request $request): array
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = $request->filled('from') ? Carbon::parse($request->query('from'))->startOfDay() : now()->subMonths(11)->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->query('to'))->endOfDay() : now()->endOfDay();

        return [$from, $to];
    }

    protected function build(User $user, string $type, Carbon $from, Carbon $to): array
    {
        return match ($type) {
            'clients' => $this->clientsReport($user, $from, $to),
            'leads' => $this->leadsReport($user, $from, $to),
            'sales' => $this->salesReport($user, $from, $to),
            'activity' => $this->activityReport($user, $from, $to),
            'organizations' => $this->organizationsReport($from, $to),
        };
    }

    protected function clientsReport(User $user, Carbon $from, Carbon $to): array
    {
        $base = fn () => Client::visibleTo($user)->whereBetween('created_at', [$from, $to]);

        $byStatus = $base()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $byTier = $base()->selectRaw('tier, COUNT(*) as total')->groupBy('tier')->pluck('total', 'tier');
        $byIndustry = $base()->selectRaw('industry, COUNT(*) as total')->whereNotNull('industry')->groupBy('industry')->orderByDesc('total')->limit(8)->pluck('total', 'industry');

        $byManager = $base()->selectRaw("account_manager_id, COUNT(*) as total, SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active, SUM(annual_revenue) as revenue")
            ->groupBy('account_manager_id')->get();
        $names = User::whereIn('id', $byManager->pluck('account_manager_id')->filter())->pluck('name', 'id');

        $rows = $byManager->map(fn ($r) => [
            'manager' => $names[$r->account_manager_id] ?? 'Unassigned',
            'clients' => (int) $r->total,
            'active' => (int) $r->active,
            'revenue' => number_format((float) $r->revenue, 2, '.', ''),
        ])->sortByDesc('clients')->values()->all();

        return [
            'summary' => [
                'Clients' => number_format($byStatus->sum()),
                'Active' => number_format($byStatus['active'] ?? 0),
                'Prospects' => number_format($byStatus['prospect'] ?? 0),
                'Churned' => number_format($byStatus['churned'] ?? 0),
            ],
            'charts' => [
                $this->chart('doughnut', 'Clients by status', $byStatus),
                $this->chart('pie', 'Clients by tier', $byTier),
                $this->chart('bar', 'Top industries', $byIndustry, 'Clients'),
            ],
            'columns' => ['Account manager', 'Clients', 'Active', 'Annual revenue (A$)'],
            'rows' => $rows,
        ];
    }

    protected function leadsReport(User $user, Carbon $from, Carbon $to): array
    {
        $base = fn () => Lead::visibleTo($user)->whereBetween('created_at', [$from, $to]);

        $byStatus = $base()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $bySource = $base()->selectRaw('source, COUNT(*) as total')->groupBy('source')->pluck('total', 'source');

        $byAssignee = $base()->selectRaw("assigned_to, COUNT(*) as total,
                SUM(CASE WHEN status = 'qualified' THEN 1 ELSE 0 END) as qualified,
                SUM(CASE WHEN status = 'converted' THEN 1 ELSE 0 END) as converted,
                SUM(CASE WHEN status = 'lost' THEN 1 ELSE 0 END) as lost,
                SUM(estimated_value) as value")
            ->groupBy('assigned_to')->get();
        $names = User::whereIn('id', $byAssignee->pluck('assigned_to')->filter())->pluck('name', 'id');

        $total = (int) $byStatus->sum();
        $converted = (int) ($byStatus['converted'] ?? 0);

        return [
            'summary' => [
                'Leads' => number_format($total),
                'Qualified' => number_format($byStatus['qualified'] ?? 0),
                'Converted' => number_format($converted),
                'Conversion rate' => $total ? round($converted / $total * 100, 1).'%' : '0%',
            ],
            'charts' => [
                $this->chart('doughnut', 'Leads by status', $byStatus),
                $this->chart('bar', 'Leads by source', $bySource, 'Leads'),
            ],
            'columns' => ['Assignee', 'Leads', 'Qualified', 'Converted', 'Lost', 'Conversion %', 'Estimated value (A$)'],
            'rows' => $byAssignee->map(fn ($r) => [
                'assignee' => $names[$r->assigned_to] ?? 'Unassigned',
                'leads' => (int) $r->total,
                'qualified' => (int) $r->qualified,
                'converted' => (int) $r->converted,
                'lost' => (int) $r->lost,
                'rate' => $r->total ? round($r->converted / $r->total * 100, 1) : 0,
                'value' => number_format((float) $r->value, 2, '.', ''),
            ])->sortByDesc('leads')->values()->all(),
        ];
    }

    protected function salesReport(User $user, Carbon $from, Carbon $to): array
    {
        $open = ['prospecting', 'qualification', 'proposal', 'negotiation'];

        $won = Opportunity::visibleTo($user)->where('stage', 'closed_won')->whereBetween('closed_at', [$from, $to])->get(['amount', 'discount_percent', 'closed_at', 'owner_id']);
        $lost = Opportunity::visibleTo($user)->where('stage', 'closed_lost')->whereBetween('closed_at', [$from, $to])->get(['owner_id']);
        $pipeline = Opportunity::visibleTo($user)->whereIn('stage', $open)->get(['amount', 'stage', 'owner_id']);

        // Monthly closed-won revenue.
        $months = collect();
        for ($m = $from->copy()->startOfMonth(); $m->lte($to); $m->addMonth()) {
            $months->push($m->copy());
        }
        $wonByMonth = $won->groupBy(fn ($o) => Carbon::parse($o->closed_at)->format('Y-m'));
        $revenue = $months->mapWithKeys(fn ($m) => [$m->format('M Y') => round((float) ($wonByMonth[$m->format('Y-m')] ?? collect())->sum('amount'), 2)]);

        $byStage = collect($open)->mapWithKeys(fn ($s) => [$s => round((float) $pipeline->where('stage', $s)->sum('amount'), 2)]);

        $ownerIds = $won->pluck('owner_id')->merge($pipeline->pluck('owner_id'))->merge($lost->pluck('owner_id'))->filter()->unique();
        $names = User::whereIn('id', $ownerIds)->pluck('name', 'id');

        $rows = $ownerIds->map(function ($id) use ($won, $lost, $pipeline, $names) {
            $w = $won->where('owner_id', $id);
            $l = $lost->where('owner_id', $id)->count();
            $closed = $w->count() + $l;

            return [
                'owner' => $names[$id] ?? 'Unknown',
                'open' => $pipeline->where('owner_id', $id)->count(),
                'pipeline' => number_format((float) $pipeline->where('owner_id', $id)->sum('amount'), 2, '.', ''),
                'won' => $w->count(),
                'won_value' => number_format((float) $w->sum('amount'), 2, '.', ''),
                'lost' => $l,
                'win_rate' => $closed ? round($w->count() / $closed * 100, 1) : 0,
            ];
        })->sortByDesc(fn ($r) => (float) $r['won_value'])->values()->all();

        $closedTotal = $won->count() + $lost->count();

        return [
            'summary' => [
                'Closed-won revenue' => 'A$'.number_format($won->sum('amount')),
                'Deals won' => number_format($won->count()),
                'Open pipeline' => 'A$'.number_format($pipeline->sum('amount')),
                'Win rate' => $closedTotal ? round($won->count() / $closedTotal * 100, 1).'%' : '0%',
            ],
            'charts' => [
                $this->chart('line', 'Closed-won revenue by month', $revenue, 'Revenue (A$)', 'col-xl-8'),
                $this->chart('bar', 'Open pipeline by stage (A$)', $byStage->keyBy(fn ($v, $k) => $k), 'Value (A$)', 'col-xl-4'),
            ],
            'columns' => ['Owner', 'Open deals', 'Pipeline (A$)', 'Won', 'Won value (A$)', 'Lost', 'Win rate %'],
            'rows' => $rows,
        ];
    }

    protected function activityReport(User $user, Carbon $from, Carbon $to): array
    {
        $base = fn () => AuditLog::query()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('organization_id', $user->organization_id))
            ->whereBetween('created_at', [$from, $to]);

        $byUser = $base()->whereNotNull('user_id')->selectRaw("user_id, COUNT(*) as total,
                SUM(CASE WHEN event = 'login' THEN 1 ELSE 0 END) as logins,
                SUM(CASE WHEN event = 'login_failed' THEN 1 ELSE 0 END) as failed,
                SUM(CASE WHEN event = 'created' THEN 1 ELSE 0 END) as created,
                SUM(CASE WHEN event = 'updated' THEN 1 ELSE 0 END) as updated,
                SUM(CASE WHEN event = 'deleted' THEN 1 ELSE 0 END) as deleted,
                MAX(created_at) as last_seen")
            ->groupBy('user_id')->get();
        $users = User::whereIn('id', $byUser->pluck('user_id'))->get(['id', 'name', 'email'])->keyBy('id');

        $byEvent = $base()->selectRaw('event, COUNT(*) as total')->groupBy('event')->orderByDesc('total')->limit(8)->pluck('total', 'event');

        return [
            'summary' => [
                'Events' => number_format($byEvent->sum()),
                'Active users' => number_format($byUser->count()),
                'Logins' => number_format($byUser->sum('logins')),
                'Failed logins' => number_format($byUser->sum('failed') + ($base()->whereNull('user_id')->where('event', 'login_failed')->count())),
            ],
            'charts' => [
                $this->chart('bar', 'Events by type', $byEvent->keyBy(fn ($v, $k) => $k), 'Events', 'col-xl-12'),
            ],
            'columns' => ['User', 'Email', 'Logins', 'Failed logins', 'Created', 'Updated', 'Deleted', 'Total events', 'Last activity'],
            'rows' => $byUser->map(fn ($r) => [
                'user' => $users[$r->user_id]->name ?? 'Deleted user',
                'email' => $users[$r->user_id]->email ?? '—',
                'logins' => (int) $r->logins,
                'failed' => (int) $r->failed,
                'created' => (int) $r->created,
                'updated' => (int) $r->updated,
                'deleted' => (int) $r->deleted,
                'total' => (int) $r->total,
                'last' => $r->last_seen ? Carbon::parse($r->last_seen)->format('Y-m-d H:i') : '',
            ])->sortByDesc('total')->values()->all(),
        ];
    }

    protected function organizationsReport(Carbon $from, Carbon $to): array
    {
        $open = ['prospecting', 'qualification', 'proposal', 'negotiation'];

        $rows = Tenant::bypass(fn () => Organization::orderBy('name')->get()->map(fn ($org) => [
            'organization' => $org->name,
            'status' => ucfirst($org->status),
            'plan' => ucfirst($org->plan),
            'users' => User::where('organization_id', $org->id)->count(),
            'clients' => Client::where('organization_id', $org->id)->count(),
            'leads' => Lead::where('organization_id', $org->id)->whereBetween('created_at', [$from, $to])->count(),
            'pipeline' => number_format((float) Opportunity::where('organization_id', $org->id)->whereIn('stage', $open)->sum('amount'), 2, '.', ''),
            'won' => number_format((float) Opportunity::where('organization_id', $org->id)->where('stage', 'closed_won')->whereBetween('closed_at', [$from, $to])->sum('amount'), 2, '.', ''),
        ])->all());

        $collection = collect($rows);

        return [
            'summary' => [
                'Organizations' => $collection->count(),
                'Users' => number_format($collection->sum('users')),
                'Clients' => number_format($collection->sum('clients')),
                'Closed-won revenue' => 'A$'.number_format($collection->sum(fn ($r) => (float) $r['won'])),
            ],
            'charts' => [
                $this->chart('bar', 'Clients per organization', $collection->pluck('clients', 'organization'), 'Clients', 'col-xl-6'),
                $this->chart('bar', 'Closed-won revenue per organization (A$)', $collection->mapWithKeys(fn ($r) => [$r['organization'] => (float) $r['won']]), 'Revenue', 'col-xl-6'),
            ],
            'columns' => ['Organization', 'Status', 'Plan', 'Users', 'Clients', 'Leads (period)', 'Open pipeline (A$)', 'Won (period, A$)'],
            'rows' => $rows,
        ];
    }

    /** Build a Chart.js config consumed by <canvas data-chart>. */
    protected function chart(string $type, string $title, $data, string $label = '', string $col = 'col-xl-4'): array
    {
        $data = collect($data);
        $labels = $data->keys()->map(fn ($k) => Str::headline((string) $k))->values();
        $values = $data->values()->map(fn ($v) => (float) $v);
        $circular = in_array($type, ['pie', 'doughnut'], true);

        $dataset = ['label' => $label ?: $title, 'data' => $values];
        if ($circular) {
            $dataset['backgroundColor'] = array_slice(self::PALETTE, 0, max(1, $values->count()));
        } elseif ($type === 'line') {
            $dataset += ['borderColor' => '#3b5bdb', 'backgroundColor' => 'rgba(59,91,219,.12)', 'fill' => true, 'tension' => 0.3];
        } else {
            $dataset += ['backgroundColor' => '#3b5bdb', 'borderRadius' => 4];
        }

        return [
            'title' => $title,
            'col' => $col,
            'empty' => $values->sum() == 0,
            'config' => [
                'type' => $type,
                'data' => ['labels' => $labels, 'datasets' => [$dataset]],
                'options' => ['plugins' => ['legend' => ['display' => $circular, 'position' => 'bottom']]],
            ],
        ];
    }
}
