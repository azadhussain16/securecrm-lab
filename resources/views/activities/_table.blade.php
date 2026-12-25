<div class="card-body">
    @if ($activities->isEmpty())
        <x-empty-state icon="bi-activity" message="No activities match your filters." />
    @else
        <ul class="timeline">
            @foreach ($activities as $activity)
                @include('activities._item', ['activity' => $activity, 'showSubject' => true])
            @endforeach
        </ul>
    @endif
</div>
@if ($activities->hasPages())
    <div class="card-footer bg-white">{{ $activities->links() }}</div>
@endif
