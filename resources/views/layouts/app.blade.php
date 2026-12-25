<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · SecureCRM</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    @stack('head')
</head>
<body>
@php($authUser = auth()->user())
@include('partials.sidebar')

<div class="app-main">
    @include('partials.topbar')

    <main class="app-content">
        @yield('content')
    </main>

    <footer class="app-footer d-flex flex-wrap justify-content-between gap-2">
        <span>SecureCRM Lab – Web Application Security Testing Environment</span>
        <span>&copy; {{ date('Y') }} SecureCRM · Synthetic demo data only</span>
    </footer>
</div>

<div class="toast-container position-fixed top-0 end-0 p-3" id="toast-container"></div>
<span id="flash-data" data-success="{{ session('success') }}" data-error="{{ session('error') }}"></span>
@stack('modals')
@stack('scripts')
</body>
</html>
