<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead>
        <tr>
            <th>Timestamp</th>
            <th>Event</th>
            <th>User</th>
            @if (auth()->user()->isSuperAdmin())<th>Organization</th>@endif
            <th>Description</th>
            <th>IP address</th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        @forelse ($logs as $log)
            <tr>
                <td class="small text-nowrap">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                <td><span class="badge {{ $log->badgeClass() }}">{{ str_replace('_', ' ', $log->event) }}</span></td>
                <td class="small">{{ $log->user?->name ?? 'System / guest' }}</td>
                @if (auth()->user()->isSuperAdmin())<td class="small">{{ $log->organization?->name ?? '—' }}</td>@endif
                <td class="small text-truncate" style="max-width:380px">{{ $log->description }}</td>
                <td class="small"><code>{{ $log->ip_address ?? '—' }}</code></td>
                <td class="text-end"><a href="{{ route('audit.show', $log) }}" class="btn btn-sm btn-light" title="Details"><i class="bi bi-eye"></i></a></td>
            </tr>
        @empty
            <tr><td colspan="7"><x-empty-state icon="bi-journal-check" message="No audit records match your filters." /></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@if ($logs->hasPages())
    <div class="card-footer bg-white">{{ $logs->links() }}</div>
@endif
