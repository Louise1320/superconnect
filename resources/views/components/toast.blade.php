@props([
    'id' => null,
    'type' => 'info',
    'title' => null,
    'message' => null,
    'autohide' => true,
    'delay' => 4500,
    'autoShow' => false,
])

@php
    $toastBorderClass = match ($type) {
        'success' => 'sc-toast-success',
        'warning' => 'sc-toast-warning',
        'danger', 'error' => 'sc-toast-danger',
        'info' => 'sc-toast-info',
        default => 'sc-toast-accent',
    };

    $icon = match ($type) {
        'success' => 'bi-check-circle-fill text-success',
        'warning' => 'bi-exclamation-triangle-fill text-warning',
        'danger', 'error' => 'bi-x-circle-fill text-danger',
        default => 'bi-info-circle-fill text-primary',
    };

    $defaultTitle = match ($type) {
        'success' => 'Success',
        'warning' => 'Attention',
        'danger', 'error' => 'Error',
        default => 'Notification',
    };
@endphp

<div
    @if ($id) id="{{ $id }}" @endif
    {{ $attributes->merge(['class' => trim("toast sc-toast {$toastBorderClass} " . ($autoShow ? 'sc-toast-auto' : ''))]) }}
    role="alert"
    aria-live="assertive"
    aria-atomic="true"
    data-bs-autohide="{{ $autohide ? 'true' : 'false' }}"
    data-bs-delay="{{ $delay }}"
>
    <div class="toast-header border-bottom-0 pb-1">
        <i class="bi {{ $icon }} me-2" aria-hidden="true"></i>
        <strong class="me-auto text-dark">{{ $title ?? $defaultTitle }}</strong>
        <small class="text-muted">Just now</small>
        <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>
    <div class="toast-body pt-1 text-secondary">
        {{ $message ?? $slot }}
    </div>
</div>
