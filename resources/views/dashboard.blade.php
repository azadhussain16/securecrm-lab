@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $chartSales = ['type' => 'bar', 'data' => ['labels' => $salesChart['labels'], 'datasets' => [['label' => 'Revenue (A$)', 'data' => $salesChart['values'], 'backgroundColor' => '#3b5bdb', 'borderRadius' => 6]]], 'options' => ['plugins' => ['legend' => ['display' => false]]]];
        $chartClients = ['type' => 'doughnut', 'data' => ['labels' => $clientStatusChart['labels'], 'datasets' => [['data' => $clientStatusChart['values'], 'backgroundColor' => ['#3b5bdb', '#16a34a', '#94a3b8', '#dc2626', '#d97706']]]], 'options' => ['plugins' => ['legend' => ['position' => 'bottom']]]];
        $chartStages = ['type' => 'bar', 'data' => ['labels' => $stageChart['labels'], 'datasets' => [['label' => 'Opportunities', 'data' => $stageChart['values'], 'backgroundColor' => ['#94a3b8', '#0891b2', '#3b5bdb', '#d97706', '#16a34a', '#dc2626'], 'borderRadius' => 4]]], 'options' => ['indexAxis' => 'y', 'plugins' => ['legend' => ['display' => false]]]];
        $chartSources = ['type' => 'pie', 'data' => ['labels' => $leadSourceChart['labels'], 'datasets' => [['data' => $leadSourceChart['values'], 'backgroundColor' => ['#3b5bdb', '#7048e8', '#0891b2', '#16a34a', '#d97706', '#dc2626', '#64748b']]]], 'options' => ['plugins' => ['legend' => ['position' => 'bottom']]]];
    @endphp
    <div class="page-header">
        <div>
            <h1>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ explode(' ', auth()->user()->name)[0] }}</h1>
            <div class="text-secondary small">Here's what's happening {{ auth()->user()->organization ? 'at '.auth()->user()->organization->name : 'across SecureCRM' }} today.</div>
        </div>
        <div class="text-secondary small"><i class="bi bi-calendar3 me-1"></i>{{ now()->format('l, d F Y') }}</div>
    </div>

    <div class="row g-3 mb-3">
        @foreach ([
            ['Total clients', number_format($stats['clients']), $stats['active_clients'].' active', 'bi-building', 'primary', route('clients.index'), 'clients.view'],
            ['Open leads', number_format($stats['leads']), $stats['new_leads'].' new in 30 days', 'bi-funnel', 'info', route('leads.index'), 'leads.view'],
            ['Active opportunities', number_format($stats['opportunities']), 'A$'.number_format($stats['pipeline']).' pipeline', 'bi-graph-up-arrow', 'success', route('opportunities.index'), 'opportunities.view'],
            ['Pending tasks', number_format($stats['tasks']), $stats['overdue'].' overdue', 'bi-check2-square', 'warning', route('tasks.index'), 'tasks.view'],
        ] as [$label, $value, $sub, $icon, $colour, $url, $perm])
            <div class="col-sm-6 col-xl-3">
                <a href="{{ auth()->user()->can($perm) ? $url : '#' }}" class="card stat-card h-100 text-decoration-none text-reset">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="stat-icon bg-{{ $colour }}-subtle text-{{ $colour }}"><i class="bi {{ $icon }}"></i></div>
                        <div>
                            <div class="stat-label">{{ $label }}</div>
                            <div class="stat-value">{{ $value }}</div>
                            <div class="small text-secondary">{{ $sub }}</div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    @if ($systemTotals)
        <div class="alert alert-light border d-flex gap-4 small mb-3">
            <span><i class="bi bi-buildings me-1"></i><strong>{{ $systemTotals['organizations'] }}</strong> organizations</span>
            <span><i class="bi bi-people me-1"></i><strong>{{ $systemTotals['users'] }}</strong> users</span>
            @if (!is_null($stats['tickets']))<span><i class="bi bi-life-preserver me-1"></i><strong>{{ $stats['tickets'] }}</strong> open tickets</span>@endif
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between"><span>Sales overview</span><span class="small text-secondary fw-normal">Closed-won revenue, last 6 months</span></div>
                <div class="card-body"><canvas height="110" data-chart="{{ json_encode($chartSales) }}"></canvas></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header">Client statistics</div>
                <div class="card-body d-flex align-items-center justify-content-center">
                    @if (count($clientStatusChart['values']))
                        <canvas style="max-height:240px" data-chart="{{ json_encode($chartClients) }}"></canvas>
                    @else
                        <x-empty-state icon="bi-pie-chart" message="No client data yet." />
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header">Pipeline by stage</div>
                <div class="card-body"><canvas height="220" data-chart="{{ json_encode($chartStages) }}"></canvas></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header">Leads by source</div>
                <div class="card-body d-flex align-items-center justify-content-center">
                    @if (count($leadSourceChart['values']))
                        <canvas style="max-height:240px" data-chart="{{ json_encode($chartSources) }}"></canvas>
                    @else
                        <x-empty-state icon="bi-pie-chart" message="No lead data yet." />
                    @endif
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between"><span>My upcoming tasks</span><a href="{{ route('tasks.index', ['mine' => 1]) }}" class="small fw-normal text-decoration-none">View all</a></div>
                <ul class="list-group list-group-flush">
                    @forelse ($upcomingTasks as $task)
                        <li class="list-group-item d-flex justify-content-between align-items-start">
                            <div>
                                <a href="{{ route('tasks.show', $task) }}" class="text-decoration-none small fw-semibold">{{ $task->title }}</a>
                                <div class="small {{ $task->isOverdue() ? 'text-danger' : 'text-secondary' }}"><i class="bi bi-clock me-1"></i>{{ $task->due_date?->format('d M, H:i') ?? 'No due date' }}</div>
                            </div>
                            <x-badge :value="$task->priority" />
                        </li>
                    @empty
                        <li class="list-group-item"><x-empty-state icon="bi-check2-all" message="No pending tasks. Nice work!" /></li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between"><span>Recent activities</span><a href="{{ route('activities.index') }}" class="small fw-normal text-decoration-none">View all</a></div>
                <div class="card-body">
                    @if ($recentActivities->isEmpty())
                        <x-empty-state icon="bi-activity" message="No activity recorded yet." />
                    @else
                        <ul class="timeline">
                            @foreach ($recentActivities as $activity)
                                @include('activities._item', ['activity' => $activity, 'showSubject' => true])
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card table-card mb-3">
                <div class="card-header">Top open opportunities</div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <tbody>
                        @forelse ($topOpportunities as $opp)
                            <tr>
                                <td><a href="{{ route('opportunities.show', $opp) }}" class="text-decoration-none fw-semibold">{{ $opp->name }}</a><div class="small text-secondary">{{ $opp->client?->company_name }}</div></td>
                                <td><x-badge :value="$opp->stage" /></td>
                                <td class="text-end fw-semibold">A${{ number_format($opp->amount) }}</td>
                            </tr>
                        @empty
                            <tr><td><x-empty-state icon="bi-graph-up" message="No open opportunities." /></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($organizationStats)
                <div class="card table-card">
                    <div class="card-header">Organization statistics</div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead><tr><th>Organization</th><th class="text-center">Users</th><th class="text-center">Clients</th><th class="text-center">Leads</th></tr></thead>
                            <tbody>
                            @foreach ($organizationStats as $org)
                                <tr>
                                    <td><a href="{{ route('organizations.show', $org) }}" class="text-decoration-none">{{ $org->name }}</a></td>
                                    <td class="text-center">{{ $org->users_count }}</td>
                                    <td class="text-center">{{ $org->clients_count }}</td>
                                    <td class="text-center">{{ $org->leads_count }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
