@extends('layouts.app')

@section('title', $meta[0])

@section('content')
    <x-page-header :title="$meta[0]" :crumbs="['Reports' => route('reports.index'), $meta[0]]">
        @can('reports.export')
            <a href="{{ route('reports.export', ['type' => $type, 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn btn-light"><i class="bi bi-filetype-csv me-1"></i> Export CSV</a>
        @endcan
    </x-page-header>

    <div class="card mb-3">
        <div class="card-body">
            <form class="row g-2 align-items-end" method="GET" action="{{ route('reports.show', $type) }}">
                <div class="col-sm-4 col-md-3">
                    <label class="form-label small">From</label>
                    <input type="date" name="from" class="form-control" value="{{ $from->toDateString() }}">
                </div>
                <div class="col-sm-4 col-md-3">
                    <label class="form-label small">To</label>
                    <input type="date" name="to" class="form-control" value="{{ $to->toDateString() }}">
                </div>
                <div class="col-sm-4 col-md-3">
                    <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Apply</button>
                    <a href="{{ route('reports.show', $type) }}" class="btn btn-link">Reset</a>
                </div>
                <div class="col-md-3 text-md-end small text-secondary">{{ $meta[1] }}</div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-3">
        @foreach ($report['summary'] as $label => $value)
            <div class="col-sm-6 col-xl-3">
                <div class="card stat-card h-100"><div class="card-body">
                    <div class="stat-label">{{ $label }}</div>
                    <div class="stat-value">{{ $value }}</div>
                </div></div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-3">
        @foreach ($report['charts'] as $chart)
            <div class="{{ $chart['col'] }}">
                <div class="card h-100">
                    <div class="card-header">{{ $chart['title'] }}</div>
                    <div class="card-body d-flex align-items-center justify-content-center">
                        @if ($chart['empty'])
                            <x-empty-state icon="bi-bar-chart" message="No data for this period." />
                        @else
                            <canvas style="max-height:280px;width:100%" data-chart='@json($chart['config'])'></canvas>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card table-card">
        <div class="card-header">Breakdown</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr>@foreach ($report['columns'] as $column)<th>{{ $column }}</th>@endforeach</tr></thead>
                <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>@foreach ($row as $cell)<td class="{{ is_numeric($cell) ? 'text-end' : '' }}">{{ $cell }}</td>@endforeach</tr>
                @empty
                    <tr><td colspan="{{ count($report['columns']) }}"><x-empty-state icon="bi-table" message="No data for this period." /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
