@extends('layouts.app')

@section('title', $document->title)

@section('content')
    @php($canDelete = auth()->user()->can('delete', $document) || $document->owner_id === auth()->id())
    <x-page-header :title="$document->title" :crumbs="['Documents' => route('documents.index'), \Illuminate\Support\Str::limit($document->title, 40)]">
        <a href="{{ route('documents.download', $document) }}" class="btn btn-primary"><i class="bi bi-download me-1"></i> Download</a>
        @can('update', $document)
            <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#docEditModal"><i class="bi bi-pencil me-1"></i> Edit</button>
        @endcan
        @if ($canDelete)
            <button class="btn btn-outline-danger" data-action-url="{{ route('documents.destroy', $document) }}" data-method="DELETE" data-confirm="Delete this document?"><i class="bi bi-trash"></i></button>
        @endif
    </x-page-header>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card text-center">
                <div class="card-body">
                    <i class="bi {{ $document->icon() }}" style="font-size:4rem"></i>
                    <h5 class="mt-2 mb-0 text-break">{{ $document->original_name }}</h5>
                    <div class="text-secondary small">{{ $document->humanSize() }} · {{ strtoupper($document->extension) }}</div>
                    <div class="mt-2"><x-badge :value="$document->visibility" /> <span class="badge bg-light text-dark border">{{ ucfirst($document->category) }}</span></div>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">Document metadata</div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4 text-secondary fw-normal">Title</dt><dd class="col-sm-8">{{ $document->title }}</dd>
                        <dt class="col-sm-4 text-secondary fw-normal">Description</dt><dd class="col-sm-8" style="white-space:pre-line">{{ $document->description ?: '—' }}</dd>
                        <dt class="col-sm-4 text-secondary fw-normal">Related to</dt>
                        <dd class="col-sm-8">@if ($document->documentable)@include('activities._subject-link', ['subject' => $document->documentable])@else — @endif</dd>
                        <dt class="col-sm-4 text-secondary fw-normal">Owner</dt><dd class="col-sm-8">{{ $document->owner?->name ?? '—' }}</dd>
                        <dt class="col-sm-4 text-secondary fw-normal">MIME type</dt><dd class="col-sm-8"><code>{{ $document->mime_type }}</code></dd>
                        <dt class="col-sm-4 text-secondary fw-normal">SHA-256</dt><dd class="col-sm-8"><code class="text-break small">{{ $document->checksum ?: '—' }}</code></dd>
                        <dt class="col-sm-4 text-secondary fw-normal">Downloads</dt><dd class="col-sm-8">{{ $document->download_count }}</dd>
                        <dt class="col-sm-4 text-secondary fw-normal">Uploaded</dt><dd class="col-sm-8">{{ $document->created_at->format('d M Y H:i') }}</dd>
                        <dt class="col-sm-4 text-secondary fw-normal">Last updated</dt><dd class="col-sm-8">{{ $document->updated_at->format('d M Y H:i') }}</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('modals')
    @can('update', $document)
        <x-modal id="docEditModal" title="Edit document" :action="route('documents.update', $document)" method="PUT" :reload="true" size="md">
            <div class="mb-3">
                <label class="form-label">Title *</label>
                <input name="title" class="form-control" value="{{ $document->title }}" required maxlength="200">
            </div>
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="form-label">Category</label>
                    <select name="category" class="form-select">
                        @foreach (App\Models\Document::CATEGORIES as $c)<option value="{{ $c }}" @selected($document->category === $c)>{{ ucfirst($c) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label">Visibility</label>
                    <select name="visibility" class="form-select">
                        @foreach (App\Models\Document::VISIBILITIES as $v)<option value="{{ $v }}" @selected($document->visibility === $v)>{{ ucfirst($v) }}</option>@endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="3" maxlength="2000">{{ $document->description }}</textarea>
            </div>
        </x-modal>
    @endcan
@endpush
