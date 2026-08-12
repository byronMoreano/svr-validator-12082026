{{-- resources/views/components/action-button.blade.php --}}
@props([
    'variant' => 'primary', // primary, secondary, success, danger, warning, info, light, dark
    'size' => null,         // sm, lg, null
    'icon' => null,         // fa-arrow-left, fa-floppy-disk, etc.
    'iconSize' => null,     // fa-xs, fa-sm, fa-lg, fa-2x...
    'href' => null,
    'type' => 'button',
])

@php
    $allowedVariants = [
        'primary' => 'primary',
        'secondary' => 'secondary',
        'success' => 'success',
        'danger' => 'danger',
        'warning' => 'warning',
        'info' => 'info',
        'light' => 'light',
        'dark' => 'dark',
    ];

    $allowedSizes = [
        'sm' => 'sm',
        'lg' => 'lg',
    ];

    $variantClass = $allowedVariants[$variant] ?? 'primary';
    $sizeClass = $size && isset($allowedSizes[$size]) ? 'btn-' . $allowedSizes[$size] : '';
    $classes = trim('btn btn-' . $variantClass . ' ' . $sizeClass);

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