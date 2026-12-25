@extends('layouts.app')

@section('title', 'Audit Logs')

@section('content')
    <x-page-header title="Audit Logs" :crumbs="['Audit Logs']" />

    <div class="card table-card">
        <div class="card-header bg-white">
            <form class="row g-2" data-table-filter="#audit-table">
                <div class="col-md-3"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search description, IP or URL…"></div>
                <div class="col-md-2">
                    <select name="event" class="form-select">
                        <option value="">All events</option>
                        @foreach ($events as $e)<option value="{{ $e }}" @selected(request('event') === $e)>{{ ucwords(str_replace('_', ' ', $e)) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="user_id" class="form-select">
                        <option value="">All users</option>
                        @foreach ($users as $u)<option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-{{ $organizations->isNotEmpty() ? '1' : '2' }}"><input type="date" name="from" value="{{ request('from') }}" class="form-control" title="From"></div>
                <div class="col-md-{{ $organizations->isNotEmpty() ? '1' : '2' }}"><input type="date" name="to" value="{{ request('to') }}" class="form-control" title="To"></div>
                @if ($organizations->isNotEmpty())
                    <div class="col-md-3">
                        <select name="organization_id" class="form-select">
                            <option value="">All organizations</option>
                            @foreach ($organizations as $o)<option value="{{ $o->id }}" @selected(request('organization_id') == $o->id)>{{ $o->name }}</option>@endforeach
                        </select>
                    </div>
                @endif
            </form>
        </div>
        <div id="audit-table" data-table-url="{{ route('audit.index') }}">
            @include('audit._table')
        </div>
    </div>
@endsection
