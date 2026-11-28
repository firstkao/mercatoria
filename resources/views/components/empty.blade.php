@props([
    'message',
    'action' => null,
    'actionUrl' => null,
])

{{-- B4: empty state seragam — pesan + satu aksi. class dari pemanggil
     (cart-empty / ol-empty / cg-empty) tetap membawa CSS halaman masing-masing. --}}
<div {{ $attributes->merge(['class' => 'x-empty']) }}>
    <p class="x-empty-msg">{{ $message }}</p>
    @if ($actionUrl && $action)
        <a href="{{ $actionUrl }}" class="x-empty-action">{{ $action }}</a>
    @endif
    {{ $slot }}
</div>
