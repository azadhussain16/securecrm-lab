{{-- SECURITY LAB hook: extra client actions (vulnerable mode only). Expects $client. --}}
<a href="{{ route('clients.print', ['id' => $client->id]) }}" target="_blank" class="btn btn-light" title="Printable profile"><i class="bi bi-printer"></i></a>
<button type="button" class="btn btn-light" data-bs-toggle="modal" data-bs-target="#websitePreviewModal" title="Website preview"><i class="bi bi-globe2"></i></button>

@push('modals')
    <div class="modal fade" id="websitePreviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <form class="modal-content" id="websitePreviewForm" method="POST" action="{{ route('clients.website-preview', ['id' => $client->id]) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Website preview</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label">Website URL</label>
                    <div class="input-group mb-3">
                        <input type="text" name="url" class="form-control" value="{{ $client->website }}" placeholder="https://www.example.com" required>
                        <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i> Fetch</button>
                    </div>
                    <div id="websitePreviewResult" class="d-none">
                        <div class="small text-secondary mb-1">Status <span data-field="status"></span> · <span data-field="content_type"></span></div>
                        <h6 data-field="title"></h6>
                        <pre class="bg-light border rounded p-2 small mb-0" style="max-height:300px;white-space:pre-wrap" data-field="preview"></pre>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endpush

@push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        document.addEventListener('DOMContentLoaded', function () {
            $('#websitePreviewForm').on('submit', function (e) {
                e.preventDefault();
                const $form = $(this);
                $.post($form.attr('action'), $form.serialize())
                    .done(function (res) {
                        const $r = $('#websitePreviewResult').removeClass('d-none');
                        ['status', 'content_type', 'title', 'preview'].forEach((k) => $r.find('[data-field="' + k + '"]').text(res[k] ?? ''));
                    })
                    .fail((xhr) => Toast.error(errorMessage(xhr)));
            });
        });
    </script>
@endpush
