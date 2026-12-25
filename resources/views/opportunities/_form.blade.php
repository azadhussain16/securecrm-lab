@php($o = $opportunity ?? null)
<div class="row g-3">
    <div class="col-md-12">
        <label class="form-label">Opportunity name *</label>
        <input name="name" class="form-control" value="{{ $o?->name }}" required maxlength="150">
    </div>
    <div class="col-md-6">
        <label class="form-label">Client *</label>
        <select name="client_id" class="form-select" required>
            <option value="">Select a client…</option>
            @foreach ($clients as $c)<option value="{{ $c->id }}" @selected($o?->client_id === $c->id || (! $o && request('client_id') == $c->id))>{{ $c->company_name }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Owner</label>
        <select name="owner_id" class="form-select" @disabled(! auth()->user()->can('leads.assign') && ! auth()->user()->seesWholeOrganization())>
            <option value="">Me</option>
            @foreach ($owners as $u)<option value="{{ $u->id }}" @selected($o?->owner_id === $u->id)>{{ $u->name }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Amount *</label>
        <input type="number" step="0.01" min="0" max="100000000" name="amount" class="form-control" value="{{ $o?->amount }}" required>
    </div>
    <div class="col-md-2">
        <label class="form-label">Currency</label>
        <select name="currency" class="form-select">
            @foreach (['AUD', 'USD', 'EUR', 'GBP', 'NZD'] as $cur)<option value="{{ $cur }}" @selected(($o?->currency ?? 'AUD') === $cur)>{{ $cur }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Discount %</label>
        <input type="number" step="0.01" min="0" max="{{ \App\Models\Opportunity::MAX_DISCOUNT }}" name="discount_percent" class="form-control" value="{{ $o?->discount_percent ?? 0 }}">
        <div class="form-text">Above {{ \App\Models\Opportunity::APPROVAL_THRESHOLD }}% requires approval.</div>
    </div>
    <div class="col-md-3">
        <label class="form-label">Probability %</label>
        <input type="number" min="0" max="100" name="probability" class="form-control" value="{{ $o?->probability }}" placeholder="Auto">
    </div>
    @unless ($o)
        <div class="col-md-6">
            <label class="form-label">Stage</label>
            <select name="stage" class="form-select">
                @foreach (['prospecting', 'qualification', 'proposal', 'negotiation'] as $s)<option value="{{ $s }}">{{ ucfirst($s) }}</option>@endforeach
            </select>
        </div>
    @endunless
    <div class="col-md-6">
        <label class="form-label">Expected close date</label>
        <input type="date" name="expected_close_date" class="form-control" value="{{ $o?->expected_close_date?->format('Y-m-d') }}">
    </div>
    <div class="col-12">
        <label class="form-label">Description</label>
        <textarea name="description" class="form-control" rows="3">{{ $o?->description }}</textarea>
    </div>
</div>
