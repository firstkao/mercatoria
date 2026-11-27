@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'required' => false,
    'hint' => null,
    'error' => null,
    // Mode bare: tanpa wrapper border/gap — input memakai kelas halaman
    // (inputClass), error memakai kelas halaman (errorClass). Untuk halaman
    // yang sudah punya bahasa visual sendiri (mis. profil au-*).
    'bare' => false,
    'inputClass' => null,
    'errorClass' => null,
])

@php
    $id = $attributes->get('id', 'field-'.str_replace(['[', ']'], ['-', ''], $name));

    // $errors hanya ada saat request nyata (ShareErrorsFromSession); di render
    // terisolasi variabelnya bisa tidak terdefinisi.
    $errorMessage = $error ?? (isset($errors) ? $errors->first($name) : null);

    $defaultInputClass = 'w-full min-w-0 border-0 bg-transparent p-0 text-sm text-ink placeholder:text-ink/40 focus:ring-0 focus:outline-none';
@endphp

@if ($bare)
    {{-- Mode bare: hanya input + error, kelas memakai bahasa halaman. --}}
    <input
        id="{{ $id }}"
        type="{{ $type }}"
        name="{{ $name }}"
        @if ($value !== null) value="{{ $value }}" @endif
        @required($required)
        {{ $attributes->except(['class', 'id'])->merge(['class' => $inputClass ?? $defaultInputClass]) }}
    >

    @if ($errorMessage)
        <p class="{{ $errorClass ?? 'text-sm text-danger mt-1' }}">{{ $errorMessage }}</p>
    @endif
@else
<div {{ $attributes->only('class')->merge(['class' => 'space-y-1']) }}>
    @if ($label)
        <label for="{{ $id }}" class="block text-sm font-semibold text-ink">
            {{ $label }}@if ($required)<span class="text-danger">*</span>@endif
        </label>
    @endif

    <div class="flex items-center gap-2 rounded-none border bg-white px-3 py-2 focus-within:ring-2 focus-within:ring-accent {{ $errorMessage ? 'border-danger' : 'border-rule' }}">
        @isset($prefix)
            <span class="shrink-0 text-sm text-ink/50">{{ $prefix }}</span>
        @endisset

        <input
            id="{{ $id }}"
            type="{{ $type }}"
            name="{{ $name }}"
            @if ($value !== null) value="{{ $value }}" @endif
            @required($required)
            {{ $attributes->except(['class', 'id'])->merge(['class' => $inputClass ?? $defaultInputClass]) }}
        >

        @isset($suffix)
            <span class="shrink-0 text-sm text-ink/50">{{ $suffix }}</span>
        @endisset
    </div>

    @if ($errorMessage)
        <p class="text-sm text-danger">{{ $errorMessage }}</p>
    @elseif ($hint)
        <p class="text-sm text-ink/50">{{ $hint }}</p>
    @endif
</div>
@endif
