@php($c = $client ?? null)
@php($canEditSensitive = $canEditSensitive ?? false)
<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label">Company name *</label>
        <input name="company_name" class="form-control" value="{{ $c?->company_name }}" required maxlength="150">
    </div>
    <div class="col-md-4">
        <label class="form-label">Industry</label>
        <input name="industry" class="form-control" value="{{ $c?->industry }}" maxlength="100">
    </div>
    <div class="col-md-4">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="{{ $c?->email }}">
    </div>
    <div class="col-md-4">
        <label class="form-label">Phone</label>
        <input name="phone" class="form-control" value="{{ $c?->phone }}">
    </div>
    <div class="col-md-4">
        <label class="form-label">Website</label>
        <input type="url" name="website" class="form-control" value="{{ $c?->website }}" placeholder="https://">
    </div>
    <div class="col-md-12">
        <label class="form-label">Address</label>
        <input name="address" class="form-control" value="{{ $c?->address }}">
    </div>
    <div class="col-md-3">
        <label class="form-label">City</label>
        <input name="city" class="form-control" value="{{ $c?->city }}">
    </div>
    <div class="col-md-3">
        <label class="form-label">State</label>
        <input name="state" class="form-control" value="{{ $c?->state }}">
    </div>
    <div class="col-md-3">
        <label class="form-label">Postcode</label>
        <input name="postcode" class="form-control" value="{{ $c?->postcode }}">
    </div>
    <div class="col-md-3">
        <label class="form-label">Country</label>
        <input name="country" class="form-control" value="{{ $c?->country ?? 'Australia' }}">
    </div>
    <div class="col-md-3">
        <label class="form-label">Status *</label>
        <select name="status" class="form-select">
            @foreach (App\Models\Client::STATUSES as $s)<option value="{{ $s }}" @selected(($c?->status ?? 'prospect') === $s)>{{ ucfirst($s) }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Tier *</label>
        <select name="tier" class="form-select">
            @foreach (App\Models\Client::TIERS as $t)<option value="{{ $t }}" @selected(($c?->tier ?? 'bronze') === $t)>{{ ucfirst($t) }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Annual revenue (A$)</label>
        <input type="number" step="0.01" min="0" name="annual_revenue" class="form-control" value="{{ $c?->annual_revenue }}">
    </div>
    <div class="col-md-3">
        <label class="form-label">Employees</label>
        <input type="number" min="0" name="employee_count" class="form-control" value="{{ $c?->employee_count }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">Source</label>
        <input name="source" class="form-control" value="{{ $c?->source }}" placeholder="Referral, website, trade show…">
    </div>
    @if (! $c && auth()->user()->can('clients.transfer') && isset($managers))
        <div class="col-md-6">
            <label class="form-label">Account manager</label>
            <select name="account_manager_id" class="form-select">
                <option value="">Me ({{ auth()->user()->name }})</option>
                @foreach ($managers as $m)
                    @continue($m->id === auth()->id())
                    <option value="{{ $m->id }}">{{ $m->name }}</option>
                @endforeach
            </select>
        </div>
    @endif
    @if ($canEditSensitive)
        <div class="col-12"><hr class="my-1"><div class="small text-secondary fw-semibold text-uppercase">Financial &amp; internal</div></div>
        <div class="col-md-6">
            <label class="form-label">Tax ID / ABN</label>
            <input name="tax_id" class="form-control" value="{{ $c?->tax_id }}" maxlength="50">
        </div>
        <div class="col-md-6">
            <label class="form-label">Credit limit (A$)</label>
            <input type="number" step="0.01" min="0" name="credit_limit" class="form-control" value="{{ $c?->credit_limit }}">
        </div>
        <div class="col-12">
            <label class="form-label">Internal notes</label>
            <textarea name="internal_notes" class="form-control" rows="3" maxlength="5000">{{ $c?->internal_notes }}</textarea>
        </div>
    @endif
</div>
