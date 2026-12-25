@extends('layouts.app')

@section('title', 'Audit record #'.$log->id)

@php
    $format = fn ($v) => is_array($v) ? json_encode($v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : (is_bool($v) ? ($v ? 'true' : 'false') : (string) $v);
@endphp

@section('content')
    <x-page-header :title="'Audit record #'.$log->id" :crumbs="['Audit Logs' => route('audit.index'), '#'.$log->id]" />

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">Event details</div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-4 text-secondary fw-normal">Event</dt><dd class="col-8"><span class="badge {{ $log->badgeClass() }}">{{ str_replace('_', ' ', $log->event) }}</span></dd>
                        <dt class="col-4 text-secondary fw-normal">Timestamp</dt><dd class="col-8">{{ $log->created_at?->format('d M Y H:i:s') }}</dd>
                        <dt class="col-4 text-secondary fw-normal">User</dt><dd class="col-8">{{ $log->user?->name ?? 'System / guest' }} @if ($log->user)<div class="text-secondary">{{ $log->user->email }}</div>@endif</dd>
                        <dt class="col-4 text-secondary fw-normal">Organization</dt><dd class="col-8">{{ $log->organization?->name ?? '—' }}</dd>
                        <dt class="col-4 text-secondary fw-normal">Record</dt><dd class="col-8">{{ $log->auditable_type ? class_basename($log->auditable_type).' #'.$log->auditable_id : '—' }}</dd>
                        <dt class="col-4 text-secondary fw-normal">Description</dt><dd class="col-8">{{ $log->description }}</dd>
                        <dt class="col-4 text-secondary fw-normal">Request</dt><dd class="col-8 text-break"><code>{{ $log->method }}</code> {{ $log->url ?? '—' }}</dd>
                        <dt class="col-4 text-secondary fw-normal">IP address</dt><dd class="col-8"><code>{{ $log->ip_address ?? '—' }}</code></dd>
                        <dt class="col-4 text-secondary fw-normal">User agent</dt><dd class="col-8 text-break text-secondary">{{ $log->user_agent ?? '—' }}</dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card table-card">
                <div class="card-header">Changes</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Field</th><th>Old value</th><th>New value</th></tr></thead>
                        <tbody>
                        @forelse ($fields as $field)
                            @php($changed = ($old[$field] ?? null) !== ($new[$field] ?? null))
                            <tr>
                                <td class="small fw-semibold">{{ $field }}</td>
                                <td class="small text-break {{ $changed && array_key_exists($field, $old) ? 'bg-danger-subtle' : '' }}">{{ array_key_exists($field, $old) ? $format($old[$field]) : '—' }}</td>
                                <td class="small text-break {{ $changed && array_key_exists($field, $new) ? 'bg-success-subtle' : '' }}">{{ array_key_exists($field, $new) ? $format($new[$field]) : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3"><x-empty-state icon="bi-arrow-left-right" message="This event has no recorded field changes." /></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
