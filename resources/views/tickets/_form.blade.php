@php($t = $ticket ?? null)
<div class="row g-3">
    <div class="col-md-12">
        <label class="form-label">Subject *</label>
        <input name="subject" class="form-control" value="{{ $t?->subject }}" required maxlength="200">
    </div>
    <div class="col-md-6">
        <label class="form-label">Client *</label>
        <select name="client_id" class="form-select" required>
            <option value="">Select a client…</option>
            @foreach ($clients as $c)<option value="{{ $c->id }}" @selected($t?->client_id === $c->id)>{{ $c->company_name }}</option>@endforeach
        </select>
    </div>
    @if ($t)
        <div class="col-md-6">
            <label class="form-label">Contact</label>
            <select name="contact_id" class="form-select">
                <option value="">— None —</option>
                @foreach ($contacts as $ct)<option value="{{ $ct->id }}" @selected($t->contact_id === $ct->id)>{{ $ct->first_name }} {{ $ct->last_name }}</option>@endforeach
            </select>
        </div>
    @endif
    <div class="col-md-{{ $t ? 3 : 6 }}">
        <label class="form-label">Assigned to</label>
        <select name="assigned_to" class="form-select">
            <option value="">{{ $t ? '— Keep current —' : 'Me' }}</option>
            @foreach ($assignees as $a)<option value="{{ $a->id }}" @selected($t?->assigned_to === $a->id)>{{ $a->name }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Priority *</label>
        <select name="priority" class="form-select">
            @foreach (\App\Models\SupportTicket::PRIORITIES as $p)<option value="{{ $p }}" @selected(($t?->priority ?? 'medium') === $p)>{{ ucfirst($p) }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Category</label>
        <select name="category" class="form-select">
            <option value="">—</option>
            @foreach (\App\Models\SupportTicket::CATEGORIES as $cat)<option value="{{ $cat }}" @selected($t?->category === $cat)>{{ ucwords(str_replace('_', ' ', $cat)) }}</option>@endforeach
        </select>
    </div>
    @if ($t)
        <div class="col-md-3">
            <label class="form-label">Status *</label>
            <select name="status" class="form-select">
                @foreach (\App\Models\SupportTicket::STATUSES as $s)<option value="{{ $s }}" @selected($t->status === $s)>{{ ucwords(str_replace('_', ' ', $s)) }}</option>@endforeach
            </select>
        </div>
    @endif
    <div class="col-12">
        <label class="form-label">Description *</label>
        <textarea name="description" class="form-control" rows="4" required>{{ $t?->description }}</textarea>
    </div>
</div>
