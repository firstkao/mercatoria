@php
    /**
     * Pill penanda "order ini milik Sócio" di permukaan admin (pesanan, progress item).
     * Warna tier konsisten dengan admin/reseller/index: aktif = warna tier,
     * pending = kuning, ditangguhkan = abu. Status none → tidak dirender apa pun.
     */
    $status = $customer?->reseller_status ?? 'none';

    if ($status === 'aktif') {
        $tiers = [
            'classic' => ['Sócio Classic', '#EAF6EE', '#167A3D'],
            'silver' => ['Sócio Silver', '#EAF4FA', '#0C6FA6'],
            'gold' => ['Sócio Gold', '#FBF3DF', '#8A6A15'],
            'platinum' => ['Sócio Platinum', '#F0EAF6', '#5B2E90'],
        ];
        [$label, $bg, $color] = $tiers[$customer?->reseller_tier] ?? ['Sócio', '#EAF6EE', '#167A3D'];
    } else {
        [$label, $bg, $color] = match ($status) {
            'pending' => ['Sócio · pending', '#FBF3DF', '#8A6A15'],
            'ditangguhkan' => ['Sócio · ditangguhkan', '#ECECF1', '#555555'],
            default => [null, null, null],
        };
    }
@endphp

@if ($label)
    <span style="display:inline-block; margin-left:6px; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; background:{{ $bg }}; color:{{ $color }}; vertical-align:middle;">{{ $label }}</span>
@endif
