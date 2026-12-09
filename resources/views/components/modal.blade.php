@props([
    'id',
    'title',
    'subtitle' => null,
    'size' => 'md',
    'centered' => true,
    'staticBackdrop' => false,
])

@php
    $dialogSize = match ($size) {
        'sm' => 'modal-sm',
        'lg' => 'modal-lg',
        'xl' => 'modal-xl',
        default => '',
    };
@endphp

<div
    {{ $attributes->merge(['class' => 'modal fade sc-modal']) }}
    id="{{ $id }}"
    tabindex="-1"
    aria-labelledby="{{ $id }}-label"
    aria-hidden="true"
    @if ($staticBackdrop) data-bs-backdrop="static" data-bs-keyboard="false" @endif
>
    <div class="modal-dialog {{ $dialogSize }} @if($centered) modal-dialog-centered @endif">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-semibold mb-0" id="{{ $id }}-label">{{ $title }}</h5>
                    @if ($subtitle)
                        <p class="text-muted small mb-0 mt-1">{{ $subtitle }}</p>
                    @endif
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                {{ $slot }}
            </div>

            @isset($footer)
                <div class="modal-footer">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</div>
