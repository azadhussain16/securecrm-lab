{{-- Developer-only vulnerability register (super administrators, vulnerable mode). --}}
@extends('layouts.app')

@section('title', 'Vulnerability register')

@section('content')
    <x-page-header title="Security Lab – vulnerability register" :crumbs="['Security Lab', 'Register']">
        <span class="badge bg-danger align-self-center">LAB_MODE=vulnerable</span>
    </x-page-header>

    <div class="alert alert-warning small">
        <i class="bi bi-shield-exclamation me-1"></i>
        Internal developer register. Do not share with testers during an assessment. Mirrors <code>docs/VULNERABILITY_REGISTER.md</code>.
    </div>

    <div class="row g-3 mb-3">
        @foreach (['Critical' => 'danger', 'High' => 'warning', 'Medium' => 'info', 'Low' => 'secondary'] as $sev => $colour)
            <div class="col-6 col-md-3">
                <a href="{{ route('lab.registry', ['severity' => $sev]) }}" class="card stat-card text-decoration-none text-reset">
                    <div class="card-body"><div class="stat-label">{{ $sev }}</div><div class="stat-value text-{{ $colour }}">{{ $counts[$sev] ?? 0 }}</div></div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="card table-card">
        <div class="card-header bg-white">
            <form class="row g-2" method="GET">
                <div class="col-md-4">
                    <select name="category" class="form-select">
                        <option value="">All categories</option>
                        @foreach ($categories as $key => $label)<option value="{{ $key }}" @selected(request('category') === $key)>{{ $key }} – {{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="severity" class="form-select">
                        <option value="">All severities</option>
                        @foreach (['Critical', 'High', 'Medium', 'Low'] as $sev)<option @selected(request('severity') === $sev)>{{ $sev }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
                <div class="col-md-2"><a href="{{ route('lab.registry') }}" class="btn btn-light w-100">Reset</a></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-top">
                <thead><tr><th>ID</th><th>Weakness</th><th>Affected route</th><th>Severity</th><th>OWASP</th><th>Status</th></tr></thead>
                <tbody>
                @foreach ($vulns as $v)
                    <tr>
                        <td class="text-nowrap"><code>{{ $v['id'] }}</code><div class="small text-secondary">{{ $categories[$v['category']] }}</div></td>
                        <td style="min-width:320px">
                            <div class="fw-semibold">{{ $v['title'] }}</div>
                            <div class="small text-secondary">{{ $v['module'] }}</div>
                            <details class="small mt-1">
                                <summary class="text-primary">Details</summary>
                                <div class="mt-1"><strong>Impact:</strong> {{ $v['impact'] }}</div>
                                <div class="mt-1"><strong>Testing objective:</strong> {{ $v['objective'] }}</div>
                                <div class="mt-1"><strong>Remediation:</strong> {{ $v['remediation'] }}</div>
                                @if ($v['toggle'])<div class="mt-1"><strong>Toggle:</strong> <code>securecrm.vulns.{{ $v['toggle'] }}</code></div>@endif
                            </details>
                        </td>
                        <td class="small"><code>{{ $v['endpoint'] }}</code></td>
                        <td>@php($c = ['Critical' => 'danger', 'High' => 'warning', 'Medium' => 'info', 'Low' => 'secondary'][$v['severity']] ?? 'secondary')<span class="badge bg-{{ $c }}">{{ $v['severity'] }}</span></td>
                        <td class="small text-nowrap">{{ $v['owasp'] }}@if ($v['api'])<br>{{ $v['api'] }}@endif</td>
                        <td><span class="badge {{ $v['status'] === 'Open' ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' }}">{{ $v['status'] }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
