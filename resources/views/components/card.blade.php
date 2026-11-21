@props([
    'padding' => 'md',
    'header' => null,
    'footer' => null,
])

@php
    $paddings = [
        'sm' => 'p-3',
        'md' => 'p-5',
        'lg' => 'p-8',
    ];

    $bodyPadding = $paddings[$padding] ?? $paddings['md'];
@endphp

{{-- `header`/`footer` bisa diisi slot atau atribut string. Kalau dua-duanya dipakai,
     Blade mengisi variabelnya dengan ComponentSlot sehingga slot otomatis menang.

     Catatan Blade 13.39: jangan menaruh teks tepat setelah tag penutup slot
     (`</x-slot>BODY`). `@endslot` ikut tercetak, slot jadi kosong, dan buffer output
     bocor. Spasi atau baris baru sesudahnya memperbaiki — jadi format multi-baris
     yang wajar aman. Ini bug framework (PR laravel/framework#61992, ditutup tanpa
     di-merge), bukan kesalahan pemakaian. --}}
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
