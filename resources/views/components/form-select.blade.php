@props([
    'name',
    'id' => null,
    'label' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'required' => false,
    'disabled' => false,
    'hint' => null,
    'error' => null,
    'bag' => 'default',
])

@php
    $selectId = $id ?? str_replace(['[', ']'], ['_', ''], $name);
    $bagErrors = isset($errors) ? $errors->getBag($bag) : null;
    $resolvedError = $error ?? ($bagErrors?->has($name) ? $bagErrors->first($name) : null);
    $hasError = filled($resolvedError);
    $resolvedValue = (string) old($name, $selected ?? '');
    $describedBy = collect([
        $hint ? "{$selectId}-hint" : null,
        $hasError ? "{$selectId}-error" : null,
    ])->filter()->implode(' ');
@endphp

<div class="mb-3">
    @if ($label)
        <label for="{{ $selectId }}" class="form-label sc-form-label">
            {{ $label }}
            @if ($required)
                <span class="text-danger" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <select
        id="{{ $selectId }}"
        name="{{ $name }}"
        @if ($required) required @endif
        @if ($disabled) disabled @endif
        @if ($hasError) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge(['class' => 'form-select' . ($hasError ? ' is-invalid' : '')]) }}
    >
        @if ($placeholder)
            <option value="" @selected($resolvedValue === '')>{{ $placeholder }}</option>
        @endif

        @foreach ($options as $optionKey => $optionLabel)
            @php
                $optValue = is_array($optionLabel) ? (string) ($optionLabel['value'] ?? $optionKey) : (string) $optionKey;
                $optText = is_array($optionLabel) ? (string) ($optionLabel['label'] ?? $optValue) : (string) $optionLabel;
            @endphp
            <option value="{{ $optValue }}" @selected($resolvedValue === $optValue)>
                {{ $optText }}
            </option>
        @endforeach

        {{ $slot }}
    </select>

    @if ($hasError)
        <div id="{{ $selectId }}-error" class="invalid-feedback d-flex align-items-center gap-1">
            <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
            <span>{{ $resolvedError }}</span>
        </div>
    @endif

    @if ($hint)
        <div id="{{ $selectId }}-hint" class="sc-form-hint">{{ $hint }}</div>
    @endif
</div>
