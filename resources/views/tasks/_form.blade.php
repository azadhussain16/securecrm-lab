@php
    $t = $task ?? null;
    $relatedKey = null;
    if ($t?->taskable) {
        $relatedKey = array_search(get_class($t->taskable), \App\Http\Controllers\TaskController::RELATED_TYPES, true) ?: null;
    }
@endphp
<div class="row g-3">
    <div class="col-12">
        <label class="form-label">Title *</label>
        <input name="title" class="form-control" value="{{ $t?->title }}" required maxlength="200">
    </div>
    <div class="col-12">
        <label class="form-label">Description</label>
        <textarea name="description" class="form-control" rows="3" maxlength="5000">{{ $t?->description }}</textarea>
    </div>
    <div class="col-md-4">
        <label class="form-label">Priority *</label>
        <select name="priority" class="form-select">
            @foreach (App\Models\Task::PRIORITIES as $p)<option value="{{ $p }}" @selected(($t?->priority ?? 'medium') === $p)>{{ ucfirst($p) }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
            @foreach (App\Models\Task::STATUSES as $s)<option value="{{ $s }}" @selected(($t?->status ?? 'pending') === $s)>{{ ucwords(str_replace('_', ' ', $s)) }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Due date</label>
        <input type="datetime-local" name="due_date" class="form-control" value="{{ $t?->due_date?->format('Y-m-d\TH:i') }}">
    </div>
    <div class="col-md-4">
        <label class="form-label">Assignee</label>
        @can('assign', App\Models\Task::class)
            <select name="assigned_to" class="form-select">
                <option value="">Me</option>
                @foreach ($assignees as $a)<option value="{{ $a->id }}" @selected($t?->assigned_to === $a->id)>{{ $a->name }}</option>@endforeach
            </select>
        @else
            <input class="form-control" value="{{ $t?->assignee?->name ?? auth()->user()->name }}" disabled>
        @endcan
    </div>
    <div class="col-md-3">
        <label class="form-label">Related to</label>
        <select name="related_type" class="form-select" data-related-type>
            <option value="">— None —</option>
            @foreach (['client' => 'Client', 'lead' => 'Lead', 'opportunity' => 'Opportunity'] as $key => $label)
                <option value="{{ $key }}" @selected($relatedKey === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-5">
        <label class="form-label">Record</label>
        <select name="related_id" class="form-select">
            <option value="">— Select record —</option>
            @foreach ($relatedOptions as $type => $options)
                <optgroup label="{{ ucfirst($type) }}s">
                    @foreach ($options as $id => $label)
                        <option value="{{ $id }}" @selected($relatedKey === $type && $t?->taskable_id === $id)>{{ $label }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
        <div class="form-text">Choose the record matching the selected type.</div>
    </div>
</div>
