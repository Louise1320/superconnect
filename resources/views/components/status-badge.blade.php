@props([
    'status',
    'label' => null,
    'size' => 'md',
    'dot' => true,
])

@php
    $normalized = str_replace('_', '-', strtolower(trim((string) $status)));

    [$badgeClass, $defaultLabel] = match ($normalized) {
        'waiting' => ['sc-status-waiting', 'Waiting'],
        'in-progress' => ['sc-status-in-progress', 'In Progress'],
        'completed' => ['sc-status-completed', 'Completed'],
        'eloped' => ['sc-status-eloped', 'Eloped'],
        'low-stock' => ['sc-status-low-stock', 'Low Stock'],
        'out-of-stock' => ['sc-status-out-of-stock', 'Out of Stock'],
        'near-expiry' => ['sc-status-near-expiry', 'Near Expiry'],
        default => ['sc-status-waiting', ucwords(str_replace('-', ' ', $normalized))],
    };

    $sizeClass = $size === 'sm' ? 'is-sm' : '';
    $displayLabel = $label ?? $defaultLabel;
@endphp

<span {{ $attributes->merge(['class' => trim("sc-status-badge {$badgeClass} {$sizeClass}")]) }}>
    @if ($dot)
        <span class="sc-status-dot" aria-hidden="true"></span>
    @endif
    <span>{{ $displayLabel }}</span>
</span>
