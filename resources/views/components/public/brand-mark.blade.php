@props([
    'variant' => 'mark',
    'tone' => 'dark',
    'class' => 'h-10 w-auto',
])

@php
    $file = match (true) {
        $variant === 'full' && $tone === 'light' => 'images/brand/dara-logo-full-light.png',
        $variant === 'full' => 'images/brand/dara-logo-full.png',
        $tone === 'light' => 'images/brand/dara-mark-light.png',
        default => 'images/brand/dara-mark.png',
    };
@endphp

<img
    src="{{ asset($file) }}"
    alt="{{ __('navigation.brand_name') }}"
    {{ $attributes->merge(['class' => "block w-auto object-contain select-none {$class}"]) }}
    loading="eager"
>
