@php($l = $lead ?? null)
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">First name *</label>
        <input name="first_name" class="form-control" value="{{ $l?->first_name }}" required maxlength="100">
    </div>
    <div class="col-md-6">
        <label class="form-label">Last name *</label>
        <input name="last_name" class="form-control" value="{{ $l?->last_name }}" required maxlength="100">
    </div>
    <div class="col-md-6">
        <label class="form-label">Company</label>
        <input name="company_name" class="form-control" value="{{ $l?->company_name }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">Job title</label>
        <input name="job_title" class="form-control" value="{{ $l?->job_title }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="{{ $l?->email }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">Phone</label>
        <input name="phone" class="form-control" value="{{ $l?->phone }}">
    </div>
    <div class="col-md-4">
        <label class="form-label">Source *</label>
        <select name="source" class="form-select">
            @foreach (\App\Models\Lead::SOURCES as $s)<option value="{{ $s }}" @selected($l?->source === $s)>{{ ucwords(str_replace('_', ' ', $s)) }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Rating *</label>
        <select name="rating" class="form-select">
            @foreach (\App\Models\Lead::RATINGS as $r)<option value="{{ $r }}" @selected(($l?->rating ?? 'warm') === $r)>{{ ucfirst($r) }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Estimated value (A$)</label>
        <input type="number" step="0.01" min="0" name="estimated_value" class="form-control" value="{{ $l?->estimated_value }}">
    </div>
    @if (! $l && auth()->user()->can('leads.assign'))
        <div class="col-md-6">
            <label class="form-label">Assign to</label>
            <select name="assigned_to" class="form-select">
                <option value="">Me</option>
                @foreach ($assignees as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach
            </select>
        </div>
    @endif
    <div class="col-12">
        <label class="form-label">Description</label>
        <textarea name="description" class="form-control" rows="3">{{ $l?->description }}</textarea>
    </div>
</div>
