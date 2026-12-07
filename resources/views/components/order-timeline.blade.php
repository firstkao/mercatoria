{{-- Umpan pemilik 6 Des — timeline cabang: rel utama = perjalanan STATUS ORDER;
     pergerakan item jadi cabang yang nyandar ke titik item mulai bergerak
     (item pre-order berbagi kloter digabung satu cabang "Kloter N").
     Cabang memakai elemen + inline style — TANPA pseudo-element — supaya aman
     di-copy ke env lain tanpa rebuild CSS. Kelas od-* global di app.css. --}}
<ol class="od-tl">
    @if ($logs->isEmpty())
        @if ($variant === 'frontend' && $order !== null)
            <li>
                <span class="od-dot"></span>
                <p class="od-tl-status">Order dibuat</p>
                <p class="od-tl-meta">{{ $order->created_at->translatedFormat('d M Y, H:i') }} · oleh sistem</p>
            </li>
            <li>
                <span class="od-dot is-on"></span>
                <p class="od-tl-status"><x-order-status-badge :status="$order->status" /> <span class="od-now">Saat ini</span></p>
                <p class="od-tl-meta">Status pesanan saat ini</p>
            </li>
        @else
            <li><p class="od-tl-meta">Belum ada perubahan status.</p></li>
        @endif
    @else
        @php($branchesByAnchor = $timeline['branches']->groupBy('anchor'))
        @php($lastMainIndex = $timeline['main']->count() - 1)

        {{-- Cabang yang event pertamanya mendahului semua log utama. --}}
        @foreach ($branchesByAnchor->get(-1, collect()) as $branch)
            @include('components.order-timeline-branch', ['branch' => $branch])
        @endforeach

        @foreach ($timeline['main'] as $i => $log)
            <x-order-timeline-row :log="$log" :variant="$variant" :is-last="$i === $lastMainIndex" />
            @foreach ($branchesByAnchor->get($i, collect()) as $branch)
                @include('components.order-timeline-branch', ['branch' => $branch])
            @endforeach
        @endforeach
    @endif
</ol>
