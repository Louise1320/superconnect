@props([
    'type' => 'info',
    'title' => null,
    'dismissible' => true,
    'icon' => null,
])

@php
    $alertClass = match ($type) {
        'success' => 'sc-alert-success',
        'warning' => 'sc-alert-warning',
        'danger', 'error' => 'sc-alert-danger',
        default => 'sc-alert-info',
    };

    $resolvedIcon = $icon ?? match ($type) {
        'success' => 'bi-check-circle-fill',
        'warning' => 'bi-exclamation-triangle-fill',
        'danger', 'error' => 'bi-x-octagon-fill',
        default => 'bi-info-circle-fill',
    };
@endphp

<div {{ $attributes->merge(['class' => "sc-alert {$alertClass} alert fade show", 'role' => 'alert']) }}>
    <i class="bi {{ $resolvedIcon }} sc-alert-icon" aria-hidden="true"></i>
    <div class="flex-grow-1">
        @if ($title)
            <div class="fw-semibold mb-1">{{ $title }}</div>
        @endif
        <div>{{ $slot }}</div>
    </div>
    @if ($dismissible)
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
    @endif
</div>
