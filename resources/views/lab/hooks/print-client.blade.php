<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $client->client_code }} – {{ $client->company_name }} · SecureCRM</title>
    @vite(['resources/scss/app.scss'])
    <style>
        body { background: #fff; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body class="p-4">
<div class="container" style="max-width: 860px">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
        <div>
            <div class="text-secondary small">{{ $client->organization?->name }} · Client profile</div>
            <h1 class="h3 fw-bold mb-0">{{ $client->company_name }}</h1>
            <div class="text-secondary">{{ $client->client_code }} · {{ ucfirst($client->status) }} · {{ ucfirst($client->tier) }}</div>
        </div>
        <div class="text-end">
            <div class="fw-bold"><i class="bi bi-shield-lock"></i> SecureCRM</div>
            <div class="small text-secondary">Printed {{ now()->format('d M Y H:i') }}</div>
            <button class="btn btn-sm btn-outline-secondary mt-2 no-print" id="printBtn">Print</button>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-6">
            <h6 class="text-uppercase text-secondary small">Company</h6>
            <table class="table table-sm">
                <tr><th class="fw-normal text-secondary">Industry</th><td>{{ $client->industry ?: '—' }}</td></tr>
                <tr><th class="fw-normal text-secondary">Website</th><td>{{ $client->website ?: '—' }}</td></tr>
                <tr><th class="fw-normal text-secondary">Employees</th><td>{{ $client->employee_count ?: '—' }}</td></tr>
                <tr><th class="fw-normal text-secondary">Annual revenue</th><td>{{ $client->annual_revenue ? 'A$'.number_format($client->annual_revenue) : '—' }}</td></tr>
                <tr><th class="fw-normal text-secondary">Credit limit</th><td>A${{ number_format($client->credit_limit) }}</td></tr>
                <tr><th class="fw-normal text-secondary">Tax ID</th><td>{{ $client->tax_id ?: '—' }}</td></tr>
            </table>
        </div>
        <div class="col-6">
            <h6 class="text-uppercase text-secondary small">Contact</h6>
            <table class="table table-sm">
                <tr><th class="fw-normal text-secondary">Email</th><td>{{ $client->email ?: '—' }}</td></tr>
                <tr><th class="fw-normal text-secondary">Phone</th><td>{{ $client->phone ?: '—' }}</td></tr>
                <tr><th class="fw-normal text-secondary">Address</th><td>{{ collect([$client->address, $client->city, $client->state, $client->postcode, $client->country])->filter()->join(', ') ?: '—' }}</td></tr>
                <tr><th class="fw-normal text-secondary">Account manager</th><td>{{ $client->accountManager?->name ?? 'Unassigned' }}</td></tr>
            </table>
        </div>
    </div>

    <h6 class="text-uppercase text-secondary small mt-3">Contacts</h6>
    <table class="table table-sm">
        <thead><tr><th>Name</th><th>Title</th><th>Email</th><th>Phone</th></tr></thead>
        <tbody>
        @forelse ($contacts as $contact)
            <tr>
                <td>{{ $contact->first_name }} {{ $contact->last_name }} @if ($contact->is_primary)<span class="badge bg-primary-subtle text-primary">Primary</span>@endif</td>
                <td>{{ $contact->job_title }}</td>
                <td>{{ $contact->email }}</td>
                <td>{{ $contact->mobile ?: $contact->phone }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-secondary">No contacts.</td></tr>
        @endforelse
        </tbody>
    </table>

    @if ($client->internal_notes)
        <h6 class="text-uppercase text-secondary small mt-3">Internal notes</h6>
        <p class="small">{{ $client->internal_notes }}</p>
    @endif

    <div class="text-secondary small border-top pt-3 mt-4">SecureCRM Lab – Web Application Security Testing Environment</div>
</div>
<script nonce="{{ Vite::cspNonce() }}">document.getElementById('printBtn').addEventListener('click', () => window.print());</script>
</body>
</html>
