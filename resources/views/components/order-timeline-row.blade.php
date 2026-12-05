{{-- Satu bahasa visual timeline untuk admin & frontend (umpan pemilik 4 Des: timeline
     admin dibuat setara halaman pelanggan — rail + titik 14px, status 15px, meta
     terbaca, note sebagai chip; bukan meta uppercase mono yang sulit dibaca).
     Kelas od-* global di app.css (ikut ter-load di layout admin). --}}
<li>
    <span class="od-dot{{ $isLast ? ' is-on' : '' }}{{ $isItemMovement ? ' is-branch' : '' }}"></span>
    <p class="od-tl-status">
        @if ($isEvent)
            {{ $label }}
        @elseif ($isLegacyStatus)
            <x-order-status-badge :status="$log->status" />
        @else
            {{ $label }}
        @endif
        @if ($isLast)
            <span class="od-now">Saat ini</span>
        @endif
    </p>
    <p class="od-tl-meta">
        {{ $log->created_at->format('d/m/Y H:i') }} · oleh {{ $actorLabel }}
    </p>
    @if ($isItemMovement)
        {{-- Cabang item: badge status baru + nama produknya (bukan kalimat datar).
             Baris lama (status null, status ditulis di kalimat note) tetap tampil aman. --}}
        <p class="od-tl-note od-tl-itemnote">
            @if (filled($log->status))
                <x-order-status-badge :status="$log->status" />
            @endif
            <span class="od-tl-item">{{ $log->note }}</span>
        </p>
    @elseif ($showNote)
        <p class="od-tl-note">{{ $log->note }}</p>
    @endif
</li>
