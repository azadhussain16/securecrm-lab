@extends('layouts.app')

@section('title', 'System Settings')

@section('content')
    <x-page-header title="System Settings" :crumbs="['System Settings']" />

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">Platform settings</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('settings.update') }}" data-ajax data-keep="true">
                        @csrf
                        @method('PUT')
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Platform name *</label>
                                <input name="platform_name" class="form-control" value="{{ $settings['platform_name'] }}" required maxlength="100">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Support email *</label>
                                <input type="email" name="support_email" class="form-control" value="{{ $settings['support_email'] }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Default plan for new organizations</label>
                                <select name="default_plan" class="form-select">
                                    @foreach (['starter', 'professional', 'enterprise'] as $p)<option value="{{ $p }}" @selected($settings['default_plan'] === $p)>{{ ucfirst($p) }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Default seat limit</label>
                                <input type="number" name="default_max_users" class="form-control" value="{{ $settings['default_max_users'] }}" min="1" max="1000">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Maintenance banner</label>
                                <input name="maintenance_banner" class="form-control" value="{{ $settings['maintenance_banner'] }}" maxlength="255" placeholder="Optional message shown to all users">
                            </div>
                            <div class="col-12">
                                <input type="hidden" name="allow_registration" value="0">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="allow_registration" value="1" id="allow_registration" @checked($settings['allow_registration'])>
                                    <label class="form-check-label" for="allow_registration">Allow self-service organization sign-up</label>
                                </div>
                            </div>
                        </div>
                        <div class="text-end mt-3"><button class="btn btn-primary"><i class="bi bi-save me-1"></i> Save settings</button></div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card mb-3">
                <div class="card-header">Environment</div>
                <ul class="list-group list-group-flush small">
                    @foreach ($environment as $label => $value)
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="text-secondary">{{ $label }}</span>
                            @if ($label === 'Lab mode')
                                <span class="badge {{ $value === 'vulnerable' ? 'bg-danger' : 'bg-success' }}">{{ $value }}</span>
                            @else
                                <span>{{ $value }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <div class="card-footer bg-white small text-secondary">Lab mode is controlled by <code>LAB_MODE</code> in <code>.env</code> and cannot be changed from the UI.</div>
            </div>

            @can('system.reset')
                <div class="card border-danger">
                    <div class="card-header bg-danger-subtle text-danger-emphasis"><i class="bi bi-exclamation-octagon me-1"></i> Reset demo environment</div>
                    <div class="card-body">
                        <p class="small mb-3">Deletes <strong>all</strong> data, including records created by testers, and restores the original seeded organizations, users and records. Everyone (including you) will be signed out.</p>
                        <form method="POST" action="{{ route('settings.demo-reset') }}" data-ajax>
                            @csrf
                            <label class="form-label small">Type <code>RESET</code> to confirm</label>
                            <input name="confirmation" class="form-control mb-2" autocomplete="off" required>
                            <button class="btn btn-danger w-100"><i class="bi bi-arrow-counterclockwise me-1"></i> Reset demo data</button>
                        </form>
                    </div>
                </div>
            @endcan
        </div>
    </div>
@endsection
