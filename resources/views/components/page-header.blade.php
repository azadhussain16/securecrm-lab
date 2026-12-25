@props(['title', 'crumbs' => []])
<div class="page-header">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Home</a></li>
                @foreach ($crumbs as $label => $url)
                    @if (is_string($label))
                        <li class="breadcrumb-item"><a href="{{ $url }}" class="text-decoration-none">{{ $label }}</a></li>
                    @else
                        <li class="breadcrumb-item active">{{ $url }}</li>
                    @endif
                @endforeach
            </ol>
        </nav>
        <h1>{{ $title }}</h1>
    </div>
    <div class="d-flex flex-wrap gap-2">{{ $slot }}</div>
</div>
