<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign in') · SecureCRM</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
<div class="login-wrapper">
    <div class="login-brand">
        <div class="d-flex align-items-center gap-2 fs-4 fw-bold">
            <span class="d-inline-grid rounded-3 p-2" style="background:rgba(255,255,255,.15)"><i class="bi bi-shield-lock"></i></span>
            SecureCRM
        </div>
        <div>
            <h2 class="fw-bold mb-3">Every client relationship,<br>one secure workspace.</h2>
            <p class="opacity-75 mb-4" style="max-width:460px">Manage organizations, clients, leads, opportunities, tasks and documents across your teams, with full activity history and audit trails.</p>
            <div class="d-flex gap-4 opacity-75 small">
                <div><i class="bi bi-buildings me-1"></i> Multi-tenant</div>
                <div><i class="bi bi-people me-1"></i> Role-based access</div>
                <div><i class="bi bi-journal-check me-1"></i> Audit logging</div>
            </div>
        </div>
        <div class="small opacity-50">SecureCRM Lab – Web Application Security Testing Environment</div>
    </div>
    <div class="login-form">
        @yield('content')
    </div>
</div>
<div class="toast-container position-fixed top-0 end-0 p-3" id="toast-container"></div>
<span id="flash-data" data-success="{{ session('success') }}" data-error="{{ session('error') }}"></span>
</body>
</html>
