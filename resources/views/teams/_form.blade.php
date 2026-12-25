@php($t = $team ?? null)
<div class="mb-3">
    <label class="form-label">Team name *</label>
    <input name="name" class="form-control" value="{{ $t?->name }}" required maxlength="100">
</div>
<div class="mb-3">
    <label class="form-label">Description</label>
    <input name="description" class="form-control" value="{{ $t?->description }}" maxlength="255">
</div>
<div class="mb-1">
    <label class="form-label">Manager</label>
    <select name="manager_id" class="form-select">
        <option value="">— Unassigned —</option>
        @foreach ($managers as $m)<option value="{{ $m->id }}" @selected($t?->manager_id === $m->id)>{{ $m->name }} ({{ $m->roleLabel() }})</option>@endforeach
    </select>
</div>
