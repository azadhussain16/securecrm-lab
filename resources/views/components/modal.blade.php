@props(['id', 'title', 'action' => '', 'method' => 'POST', 'size' => 'lg', 'submit' => 'Save', 'refresh' => null, 'reload' => false, 'files' => false])
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-{{ $size }} modal-dialog-scrollable">
        <form class="modal-content" method="POST" action="{{ $action }}" data-ajax
              @if ($refresh) data-refresh="{{ $refresh }}" @endif
              @if ($reload) data-reload="true" @endif
              @if ($files) enctype="multipart/form-data" @endif>
            @csrf
            <input type="hidden" name="_method" value="{{ $method }}">
            <div class="modal-header">
                <h5 class="modal-title">{{ $title }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                {{ $slot }}
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">{{ $submit }}</button>
            </div>
        </form>
    </div>
</div>
