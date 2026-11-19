@props(['title' => null])

<div {{ $attributes->merge(['class' => 'ord-card']) }}>
    @if ($title)
        <div class="ord-card-header">
            <h2>{{ $title }}</h2>
            @isset($actions)
                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">{{ $actions }}</div>
            @endisset
        </div>
    @endif

    {{ $slot }}
</div>
