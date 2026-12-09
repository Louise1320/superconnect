@props([
    'title',
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'sc-page-header']) }}>
    <div>
        @isset($breadcrumbs)
            <div class="mb-1">
                {{ $breadcrumbs }}
            </div>
        @endisset
        <h1 class="sc-page-header-title">{{ $title }}</h1>
        @if ($subtitle)
            <p class="sc-page-header-subtitle">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="sc-page-header-actions no-print">
            {{ $actions }}
        </div>
    @endisset
</div>
