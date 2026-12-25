{{-- SECURITY LAB view (SCL-INJ-04 / SCL-INJ-05 / SCL-DEP-01). Only routed in vulnerable mode. --}}
@extends('layouts.app')

@section('title', 'Help Center')

@section('content')
    <x-page-header title="Help Center" :crumbs="['Help Center']" />

    <div class="card mb-3">
        <div class="card-body py-4 text-center" style="background:linear-gradient(135deg,#eef2ff,#f8fafc)">
            <h2 class="h4 fw-bold mb-1">How can we help?</h2>
            <p class="text-secondary mb-3">Search guides and FAQs about using SecureCRM.</p>
            <form method="GET" action="{{ route('help.index') }}" class="mx-auto" style="max-width:520px">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="search" name="topic" class="form-control" placeholder="e.g. convert lead, approvals, documents" value="{{ $topic }}">
                    <button class="btn btn-primary">Search</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-3">
            <div class="card">
                <div class="card-header">Categories</div>
                <div class="list-group list-group-flush">
                    @foreach ($categories as $category)
                        <a href="{{ route('help.index', ['topic' => $category]) }}" class="list-group-item list-group-item-action small">{{ $category }}</a>
                    @endforeach
                </div>
            </div>
            <div class="card mt-3">
                <div class="card-body small text-secondary">
                    <i class="bi bi-life-preserver me-1"></i> Can't find what you need? Contact your organization administrator.
                </div>
            </div>
        </div>
        <div class="col-lg-9">
            <div id="help-current" class="small text-secondary mb-2"></div>

            @if (filled($topic))
                <p class="text-secondary small mb-2">
                    @if ($articles->isEmpty())
                        No articles found for "{!! $topic !!}". Try a different search term.
                    @else
                        {{ $articles->count() }} article(s) matching your search.
                    @endif
                </p>
            @endif

            <div class="accordion" id="help-articles">
                @foreach ($articles as $article)
                    <div class="accordion-item" id="article-{{ $article['id'] }}">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#body-{{ $article['id'] }}" data-article="{{ $article['id'] }}">
                                <span class="badge bg-primary-subtle text-primary me-2">{{ $article['category'] }}</span>{{ $article['title'] }}
                            </button>
                        </h3>
                        <div id="body-{{ $article['id'] }}" class="accordion-collapse collapse" data-bs-parent="#help-articles">
                            <div class="accordion-body small">
                                {{ $article['body'] }}
                                <div class="mt-2"><a href="#{{ $article['id'] }}" class="small text-decoration-none"><i class="bi bi-link-45deg"></i> Link to this article</a></div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/lab/help.js')
@endpush
