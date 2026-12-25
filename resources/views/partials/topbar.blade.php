@php
    $unreadCount = $authUser->unreadNotifications()->count();
    $recentNotifications = $authUser->notifications()->latest()->limit(6)->get();
@endphp
<header class="app-topbar">
    <button class="btn btn-light d-lg-none" data-toggle-sidebar><i class="bi bi-list"></i></button>

    <form class="global-search flex-grow-1 d-none d-md-block" action="{{ route('search') }}" method="GET">
        <div class="input-group">
            <span class="input-group-text bg-light border-end-0"><i class="bi bi-search"></i></span>
            <input type="search" name="q" class="form-control bg-light border-start-0" placeholder="Search clients, leads, opportunities…" value="{{ request()->routeIs('search') ? request('q') : '' }}">
        </div>
    </form>

    <div class="ms-auto d-flex align-items-center gap-2">
        @if ($authUser->organization)
            <span class="badge bg-primary-subtle text-primary d-none d-sm-inline"><i class="bi bi-building me-1"></i>{{ $authUser->organization->name }}</span>
        @else
            <span class="badge bg-dark-subtle text-dark d-none d-sm-inline"><i class="bi bi-globe me-1"></i>System</span>
        @endif

        <div class="dropdown">
            <button class="btn btn-light position-relative" data-bs-toggle="dropdown" aria-label="Notifications">
                <i class="bi bi-bell"></i>
                @if ($unreadCount)
                    <span id="notification-count" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                @endif
            </button>
            <div class="dropdown-menu dropdown-menu-end dropdown-notifications p-0">
                <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                    <strong>Notifications</strong>
                    @if ($unreadCount)
                        <a href="#" class="small text-decoration-none" data-mark-notifications="{{ route('notifications.read-all') }}">Mark all read</a>
                    @endif
                </div>
                @forelse ($recentNotifications as $notification)
                    <a href="{{ $notification->data['url'] ?? route('notifications.index') }}" class="dropdown-item notification-item py-2 border-bottom {{ $notification->read_at ? '' : 'unread' }}">
                        <div class="d-flex gap-2">
                            <i class="bi {{ $notification->data['icon'] ?? 'bi-bell' }} text-primary mt-1"></i>
                            <div>
                                <div class="small fw-semibold">{{ $notification->data['title'] ?? 'Notification' }}</div>
                                <div class="small text-secondary">{{ \Illuminate\Support\Str::limit($notification->data['message'] ?? '', 90) }}</div>
                                <div class="small text-secondary opacity-75">{{ $notification->created_at->diffForHumans() }}</div>
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="p-4 text-center text-secondary small">You're all caught up.</div>
                @endforelse
                <a href="{{ route('notifications.index') }}" class="dropdown-item text-center small py-2">View all notifications</a>
            </div>
        </div>

        <div class="dropdown">
            <button class="btn btn-light d-flex align-items-center gap-2" data-bs-toggle="dropdown">
                <span class="avatar avatar-sm">{{ $authUser->initials() }}</span>
                <span class="d-none d-md-inline text-start lh-sm">
                    <span class="d-block small fw-semibold">{{ $authUser->name }}</span>
                    <span class="d-block text-secondary" style="font-size:.7rem">{{ $authUser->roleLabel() }}</span>
                </span>
                <i class="bi bi-chevron-down small"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('profile.show') }}"><i class="bi bi-person me-2"></i>My profile</a></li>
                <li><a class="dropdown-item" href="{{ route('tasks.index', ['mine' => 1]) }}"><i class="bi bi-check2-square me-2"></i>My tasks</a></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Sign out</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
