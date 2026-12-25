{{-- SECURITY LAB view (SCL-AUTHZ-07): reachable by any authenticated user. --}}
@extends('layouts.app')

@section('title', 'System information')

@section('content')
    <x-page-header title="System information" :crumbs="['Administration', 'System information']" />

    <div class="row g-3">
        @foreach ($info as $section => $rows)
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header">{{ $section }}</div>
                    <ul class="list-group list-group-flush small">
                        @foreach ($rows as $label => $value)
                            <li class="list-group-item d-flex justify-content-between gap-3">
                                <span class="text-secondary">{{ $label }}</span><code class="text-end">{{ $value }}</code>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endforeach
        <div class="col-12">
            <div class="card">
                <div class="card-header">Loaded PHP extensions ({{ $extensions->count() }})</div>
                <div class="card-body d-flex flex-wrap gap-1">
                    @foreach ($extensions as $ext)<span class="badge bg-light text-dark border">{{ $ext }}</span>@endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
