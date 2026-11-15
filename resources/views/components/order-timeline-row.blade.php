@if ($variant === 'admin')
    <li class="relative">
        <span class="absolute -left-[21px] top-1.5 h-2.5 w-2.5 rounded-full{{ $isLast ? ' bg-ink' : ' bg-rule' }}"></span>
        <p class="text-[15px] {{ $isLast ? 'font-semibold text-gray-900' : 'text-gray-700' }}">
            @if ($isEvent)
                <svg width="10" height="10" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" style="vertical-align:middle;margin-right:4px;opacity:.5"><circle cx="8" cy="8" r="5"/></svg>{{ $label }}
            @elseif ($isLegacyStatus)
                <x-order-status-badge :status="$log->status" />
            @else
                {{ $label }}
            @endif
        </p>
        <p class="font-mono text-[11px] uppercase tracking-[0.1em] text-gray-500">
            {{ $log->created_at->format('d/m/Y H:i') }} · oleh {{ $actorLabel }}
            @if ($showNote) — {{ $log->note }} @endif
        </p>
    </li>
@else
    <li>
        <span class="od-dot{{ $isLast ? ' is-on' : '' }}"></span>
        <p class="od-tl-status">
            @if ($isEvent)
                <svg width="11" height="11" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" style="vertical-align:middle;margin-right:5px;opacity:.6"><circle cx="8" cy="8" r="5"/></svg>{{ $label }}
            @elseif ($isLegacyStatus)
                <x-order-status-badge :status="$log->status" />
            @else
                {{ $label }}
            @endif
        </p>
        <p class="od-tl-meta">
            {{ $log->created_at->format('d/m/Y H:i') }} · oleh {{ $actorLabel }}
            @if ($showNote) — {{ $log->note }} @endif
        </p>
    </li>
@endif
