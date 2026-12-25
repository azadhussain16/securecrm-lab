@extends('layouts.app')

@section('title', 'Reports')

@section('content')
    <x-page-header title="Reports" :crumbs="['Reports']" />

    <div class="row g-3">
        @forelse ($reports as $type => [$title, $description, $icon, $colour])
            <div class="col-md-6 col-xl-4">
                <a href="{{ route('reports.show', $type) }}" class="card stat-card h-100 text-decoration-none text-reset">
                    <div class="card-body d-flex gap-3">
                        <div class="stat-icon bg-{{ $colour }}-subtle text-{{ $colour }}"><i class="bi {{ $icon }}"></i></div>
                        <div>
                            <h5 class="mb-1">{{ $title }}</h5>
                            <p class="small text-secondary mb-2">{{ $description }}</p>
                            <span class="small text-primary">Open report <i class="bi bi-arrow-right"></i></span>
                        </div>
                    </div>
                </a>
            </div>
        @empty
            <div class="col-12"><div class="card"><x-empty-state icon="bi-bar-chart-line" message="No reports are available for your role." /></div></div>
        @endforelse
    </div>
@endsection
