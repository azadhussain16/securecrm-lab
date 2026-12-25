<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Client;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\Organization;
use App\Models\SupportTicket;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $clients = Client::visibleTo($user);
        $leads = Lead::visibleTo($user);
        $opps = Opportunity::visibleTo($user);
        $tasks = Task::visibleTo($user);

        $openStages = ['prospecting', 'qualification', 'proposal', 'negotiation'];

        $stats = [
            'clients' => (clone $clients)->count(),
            'active_clients' => (clone $clients)->where('status', 'active')->count(),
            'leads' => (clone $leads)->whereNotIn('status', ['converted', 'lost'])->count(),
            'new_leads' => (clone $leads)->where('created_at', '>=', now()->subDays(30))->count(),
            'opportunities' => (clone $opps)->whereIn('stage', $openStages)->count(),
            'pipeline' => (float) (clone $opps)->whereIn('stage', $openStages)->sum('amount'),
            'tasks' => (clone $tasks)->whereIn('status', ['pending', 'in_progress'])->count(),
            'overdue' => (clone $tasks)->whereIn('status', ['pending', 'in_progress'])->where('due_date', '<', now())->count(),
            'tickets' => $user->can('tickets.view') ? SupportTicket::visibleTo($user)->whereIn('status', ['open', 'in_progress', 'waiting'])->count() : null,
        ];

        // Closed-won revenue for the last 6 months.
        $months = collect(range(5, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i));
        $won = (clone $opps)->where('stage', 'closed_won')->where('closed_at', '>=', $months->first())
            ->get(['amount', 'closed_at'])
            ->groupBy(fn ($o) => Carbon::parse($o->closed_at)->format('Y-m'));
        $salesChart = [
            'labels' => $months->map->format('M Y')->values(),
            'values' => $months->map(fn ($m) => round((float) ($won[$m->format('Y-m')] ?? collect())->sum('amount'), 2))->values(),
        ];

        $pipelineByStage = (clone $opps)->selectRaw('stage, COUNT(*) as total, SUM(amount) as value')->groupBy('stage')->get()->keyBy('stage');
        $stageChart = [
            'labels' => collect(Opportunity::STAGES)->map(fn ($s) => ucwords(str_replace('_', ' ', $s)))->values(),
            'values' => collect(Opportunity::STAGES)->map(fn ($s) => (int) ($pipelineByStage[$s]->total ?? 0))->values(),
        ];

        $leadSources = (clone $leads)->selectRaw('source, COUNT(*) as total')->groupBy('source')->pluck('total', 'source');
        $clientStatus = (clone $clients)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $organizationStats = $user->isSuperAdmin()
            ? Organization::withCount(['users', 'clients', 'leads', 'opportunities'])->orderBy('name')->get()
            : null;

        return view('dashboard', [
            'stats' => $stats,
            'salesChart' => $salesChart,
            'stageChart' => $stageChart,
            'leadSourceChart' => ['labels' => $leadSources->keys()->map(fn ($s) => ucwords(str_replace('_', ' ', $s))), 'values' => $leadSources->values()],
            'clientStatusChart' => ['labels' => $clientStatus->keys()->map('ucfirst'), 'values' => $clientStatus->values()],
            'recentActivities' => Activity::visibleTo($user)->with(['user', 'subject'])->latest()->limit(8)->get(),
            'upcomingTasks' => Task::where('assigned_to', $user->id)->whereIn('status', ['pending', 'in_progress'])->orderBy('due_date')->limit(6)->get(),
            'topOpportunities' => (clone $opps)->whereIn('stage', $openStages)->with('client')->orderByDesc('amount')->limit(5)->get(),
            'organizationStats' => $organizationStats,
            'systemTotals' => $user->isSuperAdmin() ? ['organizations' => Organization::count(), 'users' => User::count()] : null,
        ]);
    }
}
