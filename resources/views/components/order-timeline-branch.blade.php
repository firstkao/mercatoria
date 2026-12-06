{{-- Satu cabang timeline (dipakai oleh components/order-timeline.blade.php):
     garis nyandung dari rel utama, judul kloter/nama produk, lalu daftar
     pergerakan item kronologis. >4 pergerakan: yang terlama masuk <details>.
     Semua geometri pakai inline style — aman di env tanpa rebuild CSS. --}}
@php
    $events = $branch['events'];
    $visible = $events->count() > 4 ? $events->slice($events->count() - 4)->values() : $events;
    $older = $events->count() > 4 ? $events->take($events->count() - 4)->values() : collect();
@endphp
<li style="position:relative;">
    <span class="od-dot is-branch"></span>
    {{-- sambung rel utama → cabang, lalu rel cabang turun ke bawah --}}
    <span style="position:absolute; left:8px; top:13px; width:26px; height:2px; background:rgba(12,111,166,.30); border-radius:2px;"></span>
    <span style="position:absolute; left:32px; top:13px; bottom:0; width:2px; background:rgba(12,111,166,.30); border-radius:2px;"></span>
    <div style="position:relative; margin-left:12px; padding-bottom:18px;">
        <p style="margin:0 0 8px; font-size:11px; font-weight:700; letter-spacing:.07em; text-transform:uppercase; color:#0C6FA6;">
            {{ $branch['title'] }}
            @if ($branch['items'] > 1)
                <span style="font-weight:600; text-transform:none; letter-spacing:0; color:#757575;">· {{ $branch['items'] }} item</span>
            @endif
        </p>

        @if ($older->isNotEmpty())
            <details style="margin:0 0 8px 14px;">
                <summary style="cursor:pointer; font-size:12px; color:#0C6FA6; font-weight:600; list-style:none;">
                    {{ $older->count() }} perubahan lebih awal ▾
                </summary>
                <div style="margin-top:6px;">
                    @foreach ($older as $log)
                        @include('components.order-timeline-branch-row', ['log' => $log])
                    @endforeach
                </div>
            </details>
        @endif

        @foreach ($visible as $log)
            @include('components.order-timeline-branch-row', ['log' => $log])
        @endforeach
    </div>
</li>
