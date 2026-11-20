@props(['title' => null])

<div {{ $attributes->merge(['class' => 'ord-card']) }}>
    @if ($title)
        <div class="ord-card-header">
            <h2>{{ $title }}</h2>
            @isset($actions)
                <div class="ord-card-actions">{{ $actions }}</div>
            @endisset
        </div>
    @endif

    <div class="ord-card-body">
        {{ $slot }}
    </div>
</div>
