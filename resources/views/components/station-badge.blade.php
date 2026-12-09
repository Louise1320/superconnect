@props([
    'station',
    'icon' => 'bi-geo-alt',
    'variant' => 'teal',
])

@php
    $variantClass = match ($variant) {
        'indigo' => 'sc-station-indigo',
        'slate' => 'sc-station-slate',
        'neutral' => 'sc-station-neutral',
        default => 'sc-station-teal',
    };
@endphp

<span {{ $attributes->merge(['class' => "sc-station-badge {$variantClass}"]) }}>
    <i class="bi {{ $icon }}" aria-hidden="true"></i>
    <span>{{ $station }}</span>
</span>
