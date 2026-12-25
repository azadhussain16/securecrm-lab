@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
    <x-page-header title="Notifications" :crumbs="['Notifications']">
        @if ($unreadCount)
            <button class="btn btn-light" data-action-url="{{ route('notifications.read-all') }}"><i class="bi bi-check2-all me-1"></i> Mark all as read</button>
        @endif
    </x-page-header>

    <div class="card">
        <div class="card-header bg-white">
            <ul class="nav nav-pills card-header-pills">
                <li class="nav-item"><a class="nav-link {{ $filter !== 'unread' ? 'active' : '' }}" href="{{ route('notifications.index') }}">All</a></li>
                <li class="nav-item"><a class="nav-link {{ $filter === 'unread' ? 'active' : '' }}" href="{{ route('notifications.index', ['filter' => 'unread']) }}">Unread <span class="badge bg-danger-subtle text-danger">{{ $unreadCount }}</span></a></li>
            </ul>
        </div>
        <div class="list-group list-group-flush">
            @forelse ($notifications as $notification)
                <div class="list-group-item notification-item d-flex gap-3 align-items-start {{ $notification->read_at ? '' : 'unread' }}">
                    <span class="stat-icon bg-primary-subtle text-primary rounded-3 d-grid" style="width:38px;height:38px;place-items:center"><i class="bi {{ $notification->data['icon'] ?? 'bi-bell' }}"></i></span>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between gap-2">
                            <strong class="small">{{ $notification->data['title'] ?? 'Notification' }}</strong>
                            <span class="small text-secondary text-nowrap" title="{{ $notification->created_at->format('d M Y H:i') }}">{{ $notification->created_at->diffForHumans() }}</span>
                        </div>
                        <div class="small text-secondary">{{ $notification->data['message'] ?? '' }}</div>
                    </div>
                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                        @csrf
                        <button class="btn btn-sm btn-light text-nowrap">{{ ! empty($notification->data['url']) ? 'Open' : ($notification->read_at ? 'Read' : 'Mark read') }}</button>
                    </form>
                </div>
            @empty
                <x-empty-state icon="bi-bell-slash" message="You have no notifications." />
            @endforelse
        </div>
        @if ($notifications->hasPages())
            <div class="card-footer bg-white">{{ $notifications->links() }}</div>
        @endif
    </div>
@endsection
