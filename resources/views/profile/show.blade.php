@extends('layouts.app')

@section('title', 'My profile')

@section('content')
    <x-page-header title="My profile" :crumbs="['My profile']" />

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-body text-center">
                    <span class="avatar avatar-lg mb-2">{{ $user->initials() }}</span>
                    <h5 class="mb-0">{{ $user->name }}</h5>
                    <div class="text-secondary small mb-2">{{ $user->job_title }}</div>
                    <span class="badge bg-primary-subtle text-primary">{{ $user->roleLabel() }}</span>
                </div>
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex justify-content-between"><span class="text-secondary">Email</span><span>{{ $user->email }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-secondary">Organization</span><span>{{ $user->organization?->name ?? 'System' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-secondary">Teams</span><span>{{ $user->teams->pluck('name')->join(', ') ?: '—' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-secondary">Last login</span><span>{{ $user->last_login_at?->format('d M Y H:i') ?? '—' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-secondary">Password changed</span><span>{{ $user->password_changed_at?->diffForHumans() ?? 'Never' }}</span></li>
                </ul>
            </div>

            <div class="card">
                <div class="card-header">Recent sign-in activity</div>
                <ul class="list-group list-group-flush small">
                    @forelse ($logins as $log)
                        <li class="list-group-item d-flex justify-content-between gap-2">
                            <span><span class="badge {{ $log->badgeClass() }} me-1">{{ str_replace('_', ' ', $log->event) }}</span>{{ $log->ip_address }}</span>
                            <span class="text-secondary text-nowrap">{{ $log->created_at?->diffForHumans() }}</span>
                        </li>
                    @empty
                        <li class="list-group-item text-secondary">No sign-in activity recorded.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header">Profile details</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('profile.update') }}" data-ajax data-keep="true">
                        @csrf
                        @method('PUT')
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Full name *</label>
                                <input name="name" class="form-control" value="{{ $user->name }}" required maxlength="120">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input class="form-control" value="{{ $user->email }}" disabled>
                                <div class="form-text">Contact your administrator to change your email address.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Job title</label>
                                <input name="job_title" class="form-control" value="{{ $user->job_title }}" maxlength="120">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input name="phone" class="form-control" value="{{ $user->phone }}" maxlength="50">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Bio</label>
                                <textarea name="bio" class="form-control" rows="3" maxlength="1000">{{ $user->bio }}</textarea>
                            </div>
                        </div>
                        <button class="btn btn-primary mt-3">Save changes</button>
                    </form>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">Change password</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('profile.password') }}" data-ajax data-reload="true">
                        @csrf
                        @method('PUT')
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Current password *</label>
                                <input type="password" name="current_password" class="form-control" required autocomplete="current-password">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">New password *</label>
                                <input type="password" name="password" class="form-control" required autocomplete="new-password">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Confirm new password *</label>
                                <input type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
                            </div>
                        </div>
                        <div class="form-text">At least 10 characters with upper and lower case letters, a number and a symbol. Changing your password signs out your other sessions.</div>
                        <button class="btn btn-primary mt-3">Update password</button>
                    </form>
                </div>
            </div>

            <div class="card table-card">
                <div class="card-header">API tokens</div>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>Name</th><th>Created</th><th>Last used</th></tr></thead>
                        <tbody>
                        @forelse ($tokens as $token)
                            <tr>
                                <td>{{ $token->name }}</td>
                                <td class="small">{{ $token->created_at?->format('d M Y H:i') }}</td>
                                <td class="small text-secondary">{{ $token->last_used_at?->diffForHumans() ?? 'Never' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3"><x-empty-state icon="bi-key" message="No API tokens. Tokens are issued via the API login endpoint." /></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
