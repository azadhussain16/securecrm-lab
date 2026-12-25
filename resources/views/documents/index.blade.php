@extends('layouts.app')

@section('title', 'Documents')

@section('content')
    <x-page-header title="Documents" :crumbs="['Documents']">
        @can('create', App\Models\Document::class)
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadModal"><i class="bi bi-cloud-arrow-up me-1"></i> Upload document</button>
        @endcan
        @if (\App\Lab\Lab::enabled()) @include('lab.hooks.documents-actions') @endif
    </x-page-header>

    <div class="card table-card">
        <div class="card-header bg-white">
            <form class="row g-2" data-table-filter="#document-table">
                <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search title, file name or description…"></div>
                <div class="col-md-3">
                    <select name="category" class="form-select">
                        <option value="">All categories</option>
                        @foreach (App\Models\Document::CATEGORIES as $c)<option value="{{ $c }}" @selected(request('category') === $c)>{{ ucfirst($c) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="visibility" class="form-select">
                        <option value="">Any visibility</option>
                        @foreach (App\Models\Document::VISIBILITIES as $v)<option value="{{ $v }}" @selected(request('visibility') === $v)>{{ ucfirst($v) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="owner_id" class="form-select">
                        <option value="">Any owner</option>
                        @foreach ($owners as $o)<option value="{{ $o->id }}" @selected(request('owner_id') == $o->id)>{{ $o->name }}</option>@endforeach
                    </select>
                </div>
            </form>
        </div>
        <div id="document-table" data-table-url="{{ route('documents.index') }}">
            @include('documents._table')
        </div>
    </div>
@endsection

@push('modals')
    @can('create', App\Models\Document::class)
        <x-modal id="uploadModal" title="Upload document" :action="route('documents.store')" refresh="#document-table" submit="Upload" :files="true">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">File *</label>
                    <input type="file" name="file" class="form-control" required accept="{{ collect(array_keys(App\Models\Document::ALLOWED_TYPES))->map(fn ($e) => '.'.$e)->join(',') }}">
                    <div class="form-text">Allowed: {{ implode(', ', array_keys(App\Models\Document::ALLOWED_TYPES)) }} · max {{ App\Models\Document::MAX_SIZE_KB / 1024 }} MB</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Title</label>
                    <input name="title" class="form-control" maxlength="200" placeholder="Defaults to the file name">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Category *</label>
                    <select name="category" class="form-select">
                        @foreach (App\Models\Document::CATEGORIES as $c)<option value="{{ $c }}">{{ ucfirst($c) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Visibility *</label>
                    <select name="visibility" class="form-select">
                        @foreach (App\Models\Document::VISIBILITIES as $v)<option value="{{ $v }}" @selected($v === 'organization')>{{ ucfirst($v) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Related to</label>
                    <select name="related_type" class="form-select">
                        <option value="">— None —</option>
                        <option value="client">Client</option>
                        <option value="lead">Lead</option>
                        <option value="opportunity">Opportunity</option>
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label">Record</label>
                    <select name="related_id" class="form-select">
                        <option value="">— Select record —</option>
                        @foreach ($relatedOptions as $type => $options)
                            <optgroup label="{{ ucfirst($type) }}s">
                                @foreach ($options as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="2" maxlength="2000"></textarea>
                </div>
            </div>
        </x-modal>
    @endcan
@endpush
