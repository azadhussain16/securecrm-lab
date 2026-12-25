@props(['column', 'label'])
@php
    $current = request('sort');
    $dir = $current === $column && request('dir') === 'asc' ? 'desc' : 'asc';
    $url = request()->fullUrlWithQuery(['sort' => $column, 'dir' => $dir, 'page' => null]);
@endphp
<a href="{{ $url }}" class="text-reset text-decoration-none" data-sort-link>
    {{ $label }}
    @if ($current === $column)
        <i class="bi bi-caret-{{ request('dir') === 'asc' ? 'up' : 'down' }}-fill"></i>
    @endif
</a>
