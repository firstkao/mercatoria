@props([
    'variant' => 'primary',
    'type' => 'button',
    'disabled' => false,
])

@php
    $variants = [
        'primary' => 'border-ink bg-ink text-white hover:bg-ink/90',
        'secondary' => 'border-rule bg-white text-ink hover:border-ink',
        'danger' => 'border-danger bg-danger text-white hover:bg-danger/90',
        'ghost' => 'border-transparent bg-transparent text-link hover:underline',
    ];

    $classes = 'inline-flex items-center justify-center gap-2 rounded-lg border px-4 py-2 '
        .'text-sm font-semibold transition-colors focus:outline-none focus:ring-2 focus:ring-accent '
        .'disabled:cursor-not-allowed disabled:opacity-50 '
        .($variants[$variant] ?? $variants['primary']);
@endphp

<button type="{{ $type }}" @disabled($disabled) {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
