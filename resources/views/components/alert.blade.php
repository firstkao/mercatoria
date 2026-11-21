@props([
    'variant' => 'info',
    'dismissible' => false,
])

@php
    $variants = [
        'error' => 'border-red-200 bg-red-50 text-red-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
        'info' => 'border-sky-200 bg-sky-50 text-sky-800',
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
    ];

    $classes = 'flex items-start gap-3 rounded-md border px-4 py-3 text-sm '
        .($variants[$variant] ?? $variants['info']);
@endphp

<div role="alert" {{ $attributes->merge(['class' => $classes]) }}>
    <div class="flex-1">{{ $slot }}</div>

    @if ($dismissible)
        <button type="button" aria-label="Tutup" class="shrink-0 opacity-60 transition-opacity hover:opacity-100"
                onclick="this.closest('[role=alert]').remove()">&times;</button>
    @endif
</div>
