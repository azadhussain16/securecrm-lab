<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead>
        <tr>
            <th><x-sort-link column="title" label="Document" /></th>
            <th><x-sort-link column="category" label="Category" /></th>
            <th>Related to</th>
            <th>Owner</th>
            <th>Visibility</th>
            <th><x-sort-link column="size" label="Size" /></th>
            <th><x-sort-link column="created_at" label="Uploaded" /></th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        @forelse ($documents as $doc)
            <tr>
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi {{ $doc->icon() }} fs-4"></i>
                        <div>
                            <a href="{{ route('documents.show', $doc) }}" class="fw-semibold text-decoration-none">{{ $doc->title }}</a>
                            <div class="small text-secondary">{{ $doc->original_name }}</div>
                        </div>
                    </div>
                </td>
                <td>{{ ucfirst($doc->category) }}</td>
                <td class="small">
                    @if ($doc->documentable)
                        @include('activities._subject-link', ['subject' => $doc->documentable])
                    @else
                        <span class="text-secondary">—</span>
                    @endif
                </td>
                <td class="small">{{ $doc->owner?->name ?? '—' }}</td>
                <td><x-badge :value="$doc->visibility" /></td>
                <td class="small text-secondary">{{ $doc->humanSize() }}</td>
                <td class="small text-secondary">{{ $doc->created_at->format('d M Y') }}</td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('documents.download', $doc) }}" class="btn btn-sm btn-light" title="Download"><i class="bi bi-download"></i></a>
                    @if (\App\Lab\Lab::enabled()) @include('lab.hooks.document-share-link', ['document' => $doc]) @endif
                    <a href="{{ route('documents.show', $doc) }}" class="btn btn-sm btn-light" title="Details"><i class="bi bi-info-circle"></i></a>
                </td>
            </tr>
        @empty
            <tr><td colspan="8"><x-empty-state icon="bi-folder2-open" message="No documents match your filters." /></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@if ($documents->hasPages())
    <div class="card-footer bg-white">{{ $documents->links() }}</div>
@endif
