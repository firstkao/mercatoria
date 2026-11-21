@props([
    'padding' => 'md',
])

@php
    $paddings = [
        'sm' => 'p-3',
        'md' => 'p-5',
        'lg' => 'p-8',
    ];

    $bodyPadding = $paddings[$padding] ?? $paddings['md'];
@endphp

{{-- Konstrain Blade: saat komponen dipakai dengan konten default, slot bernama harus
     ditulis SESUDAH konten default. Kalau <x-slot> ditaruh sebelum konten default,
     `@endslot` tertinggal sebagai teks, slot jadi kosong, dan buffer output bocor.
     Urutan tulis tidak memengaruhi urutan render (header tetap di atas). --}}
<div {{ $attributes->merge(['class' => 'rounded-lg border border-rule bg-white text-ink']) }}>
    @isset($header)
        <div class="border-b border-rule px-5 py-3 font-display text-base font-semibold text-ink">
            {{ $header }}
        </div>
    @endisset

    <div class="{{ $bodyPadding }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="border-t border-rule px-5 py-3 text-sm text-ink/60">
            {{ $footer }}
        </div>
    @endisset
</div>
