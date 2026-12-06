{{-- Satu baris pergerakan item di dalam cabang: badge status baru + nama produk
     + waktu. Baris lama (status null, perjalanan ditulis di note "Item X kini Y")
     tetap tampil aman — nama & status dipecah jadi tebal (sama dengan row utama). --}}
@php
    $itemParts = [];
    if (! filled($log->status) && filled($log->note)) {
        if (preg_match('/^Item\s+(.*?)\s+kini\s+(.+)$/u', (string) $log->note, $m)) {
            $itemParts = [$m[1], $m[2]];
        }
    }
@endphp
<div style="padding:0 0 12px 14px;">
    <p style="margin:0; font-size:13px; display:flex; align-items:baseline; gap:8px; flex-wrap:wrap;">
        @if (filled($log->status))
            <x-order-status-badge :status="$log->status" />
            <span style="font-weight:600;">{{ $log->note }}</span>
        @elseif ($itemParts !== [])
            <span>Item <span style="font-weight:600;">{{ $itemParts[0] }}</span> kini <span style="font-weight:600;">{{ $itemParts[1] }}</span></span>
        @else
            <span style="font-weight:600;">{{ $log->note }}</span>
        @endif
    </p>
    <p class="od-tl-meta" style="margin:2px 0 0;">{{ $log->created_at->format('d/m/Y H:i') }}</p>
</div>
