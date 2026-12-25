@php($showSubject = $showSubject ?? false)
<li>
    <span class="timeline-icon"><i class="bi {{ $activity->icon() }}"></i></span>
    <div class="d-flex justify-content-between gap-2">
        <div class="small">
            <strong>{{ $activity->user?->name ?? 'System' }}</strong>
            <span class="text-secondary">· {{ ucwords(str_replace('_', ' ', $activity->type)) }}</span>
            @if ($activity->is_internal)<span class="badge bg-warning-subtle text-warning-emphasis ms-1">Internal</span>@endif
            @if ($showSubject && $activity->subject)
                <span class="text-secondary">on</span>
                @include('activities._subject-link', ['subject' => $activity->subject])
            @endif
        </div>
        <div class="small text-secondary text-nowrap">{{ $activity->created_at->diffForHumans() }}</div>
    </div>
    @if (($activity->properties['format'] ?? null) === 'html' && \App\Lab\Lab::enabled())
        {{-- SECURITY LAB (SCL-INJ-03): rich-text rendering, only reachable in vulnerable mode --}}
        @include('lab.partials.rich-text', ['activity' => $activity])
    @else
        <div class="small mt-1">{{ $activity->description }}</div>
    @endif
</li>
