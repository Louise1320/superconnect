@props([
    'name',
    'id' => null,
    'label' => null,
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
    'required' => false,
    'disabled' => false,
    'readonly' => false,
    'hint' => null,
    'icon' => null,
    'error' => null,
    'bag' => 'default',
    'rows' => 3,
])

@php
    $inputId = $id ?? str_replace(['[', ']'], ['_', ''], $name);
    $bagErrors = isset($errors) ? $errors->getBag($bag) : null;
    $resolvedError = $error ?? ($bagErrors?->has($name) ? $bagErrors->first($name) : null);
    $hasError = filled($resolvedError);
    $resolvedValue = $type === 'password' ? '' : old($name, $value);
    $describedBy = collect([
        $hint ? "{$inputId}-hint" : null,
        $hasError ? "{$inputId}-error" : null,
    ])->filter()->implode(' ');
@endphp

<div class="mb-3">
    @if ($label)
        <label for="{{ $inputId }}" class="form-label sc-form-label">
            {{ $label }}
            @if ($required)
                <span class="text-danger" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    @if ($icon && $type !== 'textarea')
        <div class="input-group sc-input-icon-wrap @if($hasError) has-validation @endif">
            <span class="input-group-text">
                <i class="bi {{ $icon }}" aria-hidden="true"></i>
            </span>
            <input
                type="{{ $type }}"
                id="{{ $inputId }}"
                name="{{ $name }}"
                value="{{ $resolvedValue }}"
                @if ($placeholder) placeholder="{{ $placeholder }}" @endif
                @if ($required) required @endif
                @if ($disabled) disabled @endif
                @if ($readonly) readonly @endif
                @if ($hasError) aria-invalid="true" @endif
                @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
                {{ $attributes->merge(['class' => 'form-control' . ($hasError ? ' is-invalid' : '')]) }}
            >
            @if ($hasError)
                <div id="{{ $inputId }}-error" class="invalid-feedback d-flex align-items-center gap-1">
                    <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                    <span>{{ $resolvedError }}</span>
                </div>
            @endif
        </div>
    @elseif ($type === 'textarea')
        <textarea
            id="{{ $inputId }}"
            name="{{ $name }}"
            rows="{{ $rows }}"
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            @if ($required) required @endif
            @if ($disabled) disabled @endif
            @if ($readonly) readonly @endif
            @if ($hasError) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->merge(['class' => 'form-control' . ($hasError ? ' is-invalid' : '')]) }}
        >{{ $resolvedValue }}</textarea>
        @if ($hasError)
            <div id="{{ $inputId }}-error" class="invalid-feedback d-flex align-items-center gap-1">
                <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                <span>{{ $resolvedError }}</span>
            </div>
        @endif
    @else
        <input
            type="{{ $type }}"
            id="{{ $inputId }}"
            name="{{ $name }}"
            value="{{ $resolvedValue }}"
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            @if ($required) required @endif
            @if ($disabled) disabled @endif
            @if ($readonly) readonly @endif
            @if ($hasError) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->merge(['class' => 'form-control' . ($hasError ? ' is-invalid' : '')]) }}
        >
        @if ($hasError)
            <div id="{{ $inputId }}-error" class="invalid-feedback d-flex align-items-center gap-1">
                <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                <span>{{ $resolvedError }}</span>
            </div>
        @endif
    @endif

    @if ($hint)
        <div id="{{ $inputId }}-hint" class="sc-form-hint">{{ $hint }}</div>
    @endif
</div>
