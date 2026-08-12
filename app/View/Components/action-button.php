@props([
    'variant' => 'primary',
    'size' => null,   // sm | lg | null
    'icon' => null,   // ej: fa-rotate-left
    'iconSize' => null, // fa-sm | fa-lg | fa-2x, etc.
    'href' => null,
    'type' => 'button',
])

@php
    $classes = 'btn btn-' . $variant;
    if ($size) {
        $classes .= ' btn-' . $size;
    }

    $iconClass = trim('fa-solid ' . ($icon ?? '') . ' ' . ($iconSize ?? ''));
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if($icon)
            <i class="{{ $iconClass }} me-2"></i>
        @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if($icon)
            <i class="{{ $iconClass }} me-2"></i>
        @endif
        {{ $slot }}
    </button>
@endif