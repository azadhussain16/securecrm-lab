{{-- SECURITY LAB hook: quick upload (vulnerable mode only). Optional $documents for share links. --}}
<button type="button" class="btn btn-light" data-bs-toggle="modal" data-bs-target="#quickUploadModal"><i class="bi bi-lightning-charge me-1"></i> Quick upload</button>

@push('modals')
    <x-modal id="quickUploadModal" title="Quick upload" :action="route('documents.quick-upload')" size="md" submit="Upload" :reload="true" :files="true">
        <div class="mb-3">
            <label class="form-label">File *</label>
            <input type="file" name="file" class="form-control" required>
            <div class="form-text">Share any file with your organization in one step.</div>
        </div>
        <div>
            <label class="form-label">Title</label>
            <input name="title" class="form-control" maxlength="200" placeholder="Defaults to the file name">
        </div>
    </x-modal>
@endpush
