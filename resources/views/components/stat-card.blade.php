@props([
    'icon' => 'bi-activity',
    'value' => '0',
    'label' => '',
    'variant' => 'primary',
    'trend' => null,
    'trendType' => 'neutral',
])

@php
    $iconClass = match ($variant) {
        'success' => 'is-success',
        'warning' => 'is-warning',
        'danger' => 'is-danger',
        'info' => 'is-info',
        'purple' => 'is-purple',
        default => 'is-primary',
    };

    $trendClass = match ($trendType) {
        'up' => 'is-up',
        'down' => 'is-down',
        default => 'is-neutral',
    };

    $trendIcon = match ($trendType) {
        'up' => 'bi-arrow-up-right',
        'down' => 'bi-arrow-down-right',
        default => 'bi-dash',
    };
@endphp

<div {{ $attributes->merge(['class' => 'sc-stat-card']) }}>
    <div class="sc-stat-main">
        <div class="sc-stat-label">{{ $label }}</div>
        <div class="sc-stat-value-row">
            <div class="sc-stat-value">{{ $value }}</div>
            @if ($trend)
                <span class="sc-stat-trend {{ $trendClass }}">
                    <i class="bi {{ $trendIcon }}" aria-hidden="true"></i>
                    <span>{{ $trend }}</span>
                </span>
            @endif
        </div>
    </div>
    <div class="sc-stat-icon {{ $iconClass }}" aria-hidden="true">
        <i class="bi {{ $icon }}"></i>
    </div>
</div>
