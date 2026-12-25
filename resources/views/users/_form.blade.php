@php($u = $user ?? null)
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Full name *</label>
        <input name="name" class="form-control" value="{{ $u?->name }}" required maxlength="120">
    </div>
    <div class="col-md-6">
        <label class="form-label">Email *</label>
        <input type="email" name="email" class="form-control" value="{{ $u?->email }}" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">Job title</label>
        <input name="job_title" class="form-control" value="{{ $u?->job_title }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">Phone</label>
        <input name="phone" class="form-control" value="{{ $u?->phone }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">Role *</label>
        <select name="role" class="form-select" required>
            @foreach ($roles as $key => $label)<option value="{{ $key }}" @selected($u?->primaryRole() === $key)>{{ $label }}</option>@endforeach
        </select>
    </div>
    @if (! $u && isset($organizations) && $organizations->isNotEmpty())
        <div class="col-md-6">
            <label class="form-label">Organization</label>
            <select name="organization_id" class="form-select">
                <option value="">— System (super administrators only) —</option>
                @foreach ($organizations as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach
            </select>
        </div>
    @endif
    @if ($teams->isNotEmpty())
        <div class="col-md-6">
            <label class="form-label">Teams</label>
            <select name="teams[]" class="form-select" multiple size="3">
                @foreach ($teams as $t)<option value="{{ $t->id }}" @selected($u && $u->teams->contains($t->id))>{{ $t->name }}</option>@endforeach
            </select>
            <div class="form-text">Hold Ctrl / Cmd to select multiple.</div>
        </div>
    @endif
    <div class="col-md-6">
        <label class="form-label">{{ $u ? 'New password' : 'Password *' }}</label>
        <input type="password" name="password" class="form-control" autocomplete="new-password" {{ $u ? '' : 'required' }}>
        <div class="form-text">Min. 10 characters incl. upper &amp; lower case, number and symbol.</div>
    </div>
    <div class="col-md-6">
        <label class="form-label">Confirm password</label>
        <input type="password" name="password_confirmation" class="form-control" autocomplete="new-password">
    </div>
    <div class="col-12">
        <input type="hidden" name="is_active" value="0">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active_{{ $u?->id ?? 'new' }}" @checked($u?->is_active ?? true)>
            <label class="form-check-label" for="is_active_{{ $u?->id ?? 'new' }}">Account active</label>
        </div>
    </div>
</div>
