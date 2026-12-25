@php($o = $organization ?? null)
@php($tenantEdit = $tenantEdit ?? false)
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Organization name *</label>
        <input name="name" class="form-control" value="{{ $o?->name }}" required maxlength="150">
    </div>
    @unless ($tenantEdit)
        <div class="col-md-6">
            <label class="form-label">Domain</label>
            <input name="domain" class="form-control" value="{{ $o?->domain }}" placeholder="example.test">
        </div>
    @endunless
    <div class="col-md-6">
        <label class="form-label">Industry</label>
        <input name="industry" class="form-control" value="{{ $o?->industry }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="{{ $o?->email }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">Phone</label>
        <input name="phone" class="form-control" value="{{ $o?->phone }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">Website</label>
        <input type="url" name="website" class="form-control" value="{{ $o?->website }}" placeholder="https://">
    </div>
    <div class="col-md-12">
        <label class="form-label">Address</label>
        <input name="address" class="form-control" value="{{ $o?->address }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">City</label>
        <input name="city" class="form-control" value="{{ $o?->city }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">Country</label>
        <input name="country" class="form-control" value="{{ $o?->country ?? 'Australia' }}">
    </div>
    @unless ($tenantEdit)
        <div class="col-md-4">
            <label class="form-label">Plan *</label>
            <select name="plan" class="form-select">
                @foreach (['starter', 'professional', 'enterprise'] as $p)<option value="{{ $p }}" @selected($o?->plan === $p)>{{ ucfirst($p) }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label">Status *</label>
            <select name="status" class="form-select">
                @foreach (['active', 'trial', 'suspended'] as $s)<option value="{{ $s }}" @selected($o?->status === $s)>{{ ucfirst($s) }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label">Max users *</label>
            <input type="number" name="max_users" class="form-control" value="{{ $o?->max_users ?? 10 }}" min="1" max="1000">
        </div>
    @endunless
</div>
