@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Welcome back</h1>
        <p class="text-secondary mb-0">Sign in to your SecureCRM workspace.</p>
    </div>

    @if (session('status'))
        <div class="alert alert-info small">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf
        <input type="hidden" name="redirect" value="{{ request('redirect') }}">
        <div class="mb-3">
            <label for="email" class="form-label">Email address</label>
            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <div class="d-flex justify-content-between">
                <label for="password" class="form-label">Password</label>
                <a href="{{ route('password.request') }}" class="small text-decoration-none">Forgot password?</a>
            </div>
            <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required autocomplete="current-password">
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" id="remember">
            <label class="form-check-label" for="remember">Keep me signed in</label>
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2"><i class="bi bi-box-arrow-in-right me-1"></i> Sign in</button>
    </form>

    @if (!empty($demoAccounts))
        <div class="card mt-4 demo-accounts">
            <div class="card-header d-flex justify-content-between align-items-center bg-light">
                <span><i class="bi bi-person-badge me-1"></i> Demo accounts</span>
                <span class="text-secondary fw-normal">Password: <code data-bs-toggle="tooltip" title="Shared by all demo accounts">{{ \App\Services\DemoAccounts::password() }}</code></span>
            </div>
            <div class="card-body p-2">
                <table class="table table-sm table-hover mb-1">
                    <tbody>
                    @foreach ($demoAccounts as $account)
                        <tr class="cursor-pointer" data-fill-login="{{ $account['email'] }}" data-password="{{ \App\Services\DemoAccounts::password() }}">
                            <td><code>{{ $account['email'] }}</code></td>
                            <td class="text-secondary">{{ \App\Support\Roles::label($account['role']) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <div class="text-secondary px-2 pb-1">Click an account to fill in the form. <a href="{{ route('demo-accounts') }}">All demo accounts</a></div>
            </div>
        </div>
    @endif
@endsection
