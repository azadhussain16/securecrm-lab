@php
    $nav = [
        ['section' => 'Overview'],
        ['route' => 'dashboard', 'icon' => 'bi-grid-1x2', 'label' => 'Dashboard', 'active' => 'dashboard'],
        ['route' => 'notifications.index', 'icon' => 'bi-bell', 'label' => 'Notifications', 'active' => 'notifications.*'],
        ['section' => 'Sales & Clients'],
        ['route' => 'clients.index', 'icon' => 'bi-building', 'label' => 'Clients', 'active' => 'clients.*', 'can' => 'clients.view'],
        ['route' => 'leads.index', 'icon' => 'bi-funnel', 'label' => 'Leads', 'active' => 'leads.*', 'can' => 'leads.view'],
        ['route' => 'opportunities.index', 'icon' => 'bi-graph-up-arrow', 'label' => 'Opportunities', 'active' => 'opportunities.*', 'can' => 'opportunities.view'],
        ['route' => 'tickets.index', 'icon' => 'bi-life-preserver', 'label' => 'Support Tickets', 'active' => 'tickets.*', 'can' => 'tickets.view'],
        ['section' => 'Work'],
        ['route' => 'tasks.index', 'icon' => 'bi-check2-square', 'label' => 'Tasks', 'active' => 'tasks.*', 'can' => 'tasks.view'],
        ['route' => 'activities.index', 'icon' => 'bi-activity', 'label' => 'Activities', 'active' => 'activities.*', 'can' => 'clients.view'],
        ['route' => 'documents.index', 'icon' => 'bi-folder2-open', 'label' => 'Documents', 'active' => 'documents.*', 'can' => 'documents.view'],
        ['route' => 'reports.index', 'icon' => 'bi-bar-chart-line', 'label' => 'Reports', 'active' => 'reports.*', 'can' => 'reports.view'],
        ['section' => 'Administration'],
        ['route' => 'organizations.index', 'icon' => 'bi-buildings', 'label' => 'Organizations', 'active' => 'organizations.*', 'can' => 'organizations.manage'],
        ['route' => 'organization.profile', 'icon' => 'bi-building-gear', 'label' => 'My Organization', 'active' => 'organization.*', 'can' => 'organizations.view-own', 'tenant' => true],
        ['route' => 'users.index', 'icon' => 'bi-people', 'label' => 'Users', 'active' => 'users.*', 'can' => 'users.view'],
        ['route' => 'teams.index', 'icon' => 'bi-diagram-3', 'label' => 'Teams', 'active' => 'teams.*', 'can' => 'teams.view', 'tenant' => true],
        ['route' => 'audit.index', 'icon' => 'bi-journal-check', 'label' => 'Audit Logs', 'active' => 'audit.*', 'can' => 'audit.view'],
        ['route' => 'settings.index', 'icon' => 'bi-sliders', 'label' => 'System Settings', 'active' => 'settings.*', 'can' => 'system.settings'],
        ['section' => 'Help & Developers'],
        ['route' => 'help.index', 'icon' => 'bi-question-circle', 'label' => 'Help Center', 'active' => 'help.*'],
        ['url' => url('/api/documentation'), 'icon' => 'bi-code-slash', 'label' => 'API Documentation', 'active' => 'l5-swagger.*', 'target' => '_blank'],
    ];

    // Hide section headings that have no visible items beneath them.
    $visible = [];
    $pendingSection = null;
    foreach ($nav as $item) {
        if (isset($item['section'])) { $pendingSection = $item; continue; }
        if (isset($item['can']) && ! $authUser->can($item['can'])) { continue; }
        if (isset($item['route']) && ! Route::has($item['route'])) { continue; }
        if (! empty($item['tenant']) && ! $authUser->organization_id) { continue; }
        if ($pendingSection) { $visible[] = $pendingSection; $pendingSection = null; }
        $visible[] = $item;
    }
@endphp
<aside class="app-sidebar">
    <a href="{{ route('dashboard') }}" class="brand">
        <span class="brand-icon"><i class="bi bi-shield-lock"></i></span>
        <span>SecureCRM</span>
    </a>
    <nav class="nav flex-column pb-4">
        @foreach ($visible as $item)
            @if (isset($item['section']))
                <div class="nav-section">{{ $item['section'] }}</div>
            @else
                <a class="nav-link {{ request()->routeIs($item['active']) ? 'active' : '' }}"
                   href="{{ $item['url'] ?? route($item['route']) }}" @isset($item['target']) target="{{ $item['target'] }}" rel="noopener" @endisset>
                    <i class="bi {{ $item['icon'] }}"></i> {{ $item['label'] }}
                </a>
            @endif
        @endforeach
    </nav>
</aside>
