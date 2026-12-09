@props([
    'id',
    'title' => 'Confirm Action',
    'message' => 'Are you sure you want to continue? This action may not be reversible.',
    'confirmText' => 'Confirm',
    'cancelText' => 'Cancel',
    'variant' => 'danger',
    'action' => null,
    'method' => 'POST',
    'icon' => null,
])

@php
    $iconClass = match ($variant) {
        'warning' => 'is-warning',
        'primary' => 'is-primary',
        default => 'is-danger',
    };

    $resolvedIcon = $icon ?? match ($variant) {
        'warning' => 'bi-exclamation-triangle',
        'primary' => 'bi-question-circle',
        default => 'bi-shield-exclamation',
    };

    $confirmButtonClass = match ($variant) {
        'warning' => 'btn-warning text-dark',
        'primary' => 'btn-primary',
        default => 'btn-danger',
    };

    $upperMethod = strtoupper($method);
    $formMethod = in_array($upperMethod, ['GET', 'POST'], true) ? $upperMethod : 'POST';
@endphp

<div
    class="modal fade sc-modal"
    id="{{ $id }}"
    tabindex="-1"
    aria-labelledby="{{ $id }}-label"
    aria-hidden="true"
>
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-body text-center pt-4 pb-3">
                <div class="sc-confirm-icon {{ $iconClass }}">
                    <i class="bi {{ $resolvedIcon }}" aria-hidden="true"></i>
                </div>
                <h5 class="fw-semibold text-dark mb-2" id="{{ $id }}-label" data-sc-confirm-title-target>
                    {{ $title }}
                </h5>
                <p class="text-muted small mb-0" data-sc-confirm-message-target>
                    {{ $message }}
                </p>
            </div>
            <div class="modal-footer justify-content-center border-top-0 bg-transparent pt-0 pb-4 gap-2">
                <button type="button" class="btn btn-light border px-3" data-bs-dismiss="modal">
                    {{ $cancelText }}
                </button>

                @if ($action)
                    <form method="{{ $formMethod }}" action="{{ $action }}">
                        @csrf
                        @if ($formMethod === 'POST' && $upperMethod !== 'POST')
                            @method($upperMethod)
                        @endif
                        <button type="submit" class="btn {{ $confirmButtonClass }} px-3">
                            {{ $confirmText }}
                        </button>
                    </form>
                @else
                    <button type="button" class="btn {{ $confirmButtonClass }} px-3" data-bs-dismiss="modal">
                        {{ $confirmText }}
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>
