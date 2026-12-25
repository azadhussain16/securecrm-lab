@props(['icon' => 'bi-inbox', 'message' => 'No records found.'])
<div class="empty-state">
    <i class="bi {{ $icon }}"></i>
    <div>{{ $message }}</div>
    {{ $slot }}
</div>
