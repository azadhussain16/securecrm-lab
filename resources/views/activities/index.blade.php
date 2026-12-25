@extends('layouts.app')

@section('title', 'Activities')

@section('content')
    <x-page-header title="Activities" :crumbs="['Activities']" />

    <div class="card">
        <div class="card-header bg-white">
            <form class="row g-2" data-table-filter="#activity-table">
                <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search activity descriptions…"></div>
                <div class="col-md-3">
                    <select name="type" class="form-select">
                        <option value="">All types</option>
                        @foreach (App\Models\Activity::TYPES as $t)<option value="{{ $t }}" @selected(request('type') === $t)>{{ ucwords(str_replace('_', ' ', $t)) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control" title="From date"></div>
                <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control" title="To date"></div>
            </form>
        </div>
        <div id="activity-table" data-table-url="{{ route('activities.index') }}">
            @include('activities._table')
        </div>
    </div>
@endsection
