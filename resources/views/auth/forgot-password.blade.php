@extends('layouts.guest')

@section('title', 'Reset password')

@section('content')
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Forgot your password?</h1>
        <p class="text-secondary mb-0">Enter your email address and we'll send you a reset link.</p>
    </div>

    @if (session('status'))
        <div class="alert alert-success small">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="mb-3">
            <label for="email" class="form-label">Email address</label>
            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required autofocus>
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-primary w-100">Send reset link</button>
    </form>
    <p class="text-center mt-4 small"><a href="{{ route('login') }}" class="text-decoration-none"><i class="bi bi-arrow-left"></i> Back to sign in</a></p>
    <p class="text-center text-secondary small">In this lab, outgoing mail is written to <code>storage/logs</code>, not sent.</p>
@endsection
