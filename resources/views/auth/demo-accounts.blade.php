@extends('layouts.guest')

@section('title', 'Demo accounts')

@section('content')
    <div class="mb-3">
        <a href="{{ route('login') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Back to sign in</a>
        <h1 class="h4 fw-bold mt-2 mb-1">Demo accounts</h1>
        <p class="text-secondary small mb-0">All seeded accounts share the password <code>{{ \App\Services\DemoAccounts::password() }}</code>. All data is synthetic.</p>
    </div>
    <div class="demo-accounts" style="max-height:70vh;overflow:auto">
        <table class="table table-sm table-hover">
            <thead><tr><th>Email</th><th>Role</th><th>Organization</th></tr></thead>
            <tbody>
            @foreach ($accounts as $account)
                <tr>
                    <td><code>{{ $account['email'] }}</code></td>
                    <td>{{ \App\Support\Roles::label($account['role']) }}</td>
                    <td class="text-secondary">{{ $account['organization'] ?? 'System' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
