{{-- SECURITY LAB hook: direct share link for a document (vulnerable mode only). Expects $document. --}}
<a href="{{ route('lab.files.serve', ['id' => $document->id, 'name' => $document->original_name]) }}" target="_blank" class="btn btn-sm btn-light" title="Open shareable link"><i class="bi bi-link-45deg"></i></a>
