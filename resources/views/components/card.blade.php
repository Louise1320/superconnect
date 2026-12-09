@props([
    'title' => null,
    'subtitle' => null,
    'noPadding' => false,
])

<div {{ $attributes->merge(['class' => 'sc-card']) }}>
    @if ($title || isset($actions) || isset($header))
        <div class="sc-card-header">
            @isset($header)
                {{ $header }}
            @else
                <div>
                    @if ($title)
                        <h2 class="sc-card-title">{{ $title }}</h2>
                    @endif
                    @if ($subtitle)
                        <p class="sc-card-subtitle">{{ $subtitle }}</p>
                    @endif
                </div>
                @isset($actions)
                    <div class="d-flex align-items-center gap-2 no-print">
                        {{ $actions }}
                    </div>
                @endisset
            @endisset
        </div>
    @endif

    <div @class(['sc-card-body' => ! $noPadding])>
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="sc-card-footer">
            {{ $footer }}
        </div>
    @endisset
</div>
