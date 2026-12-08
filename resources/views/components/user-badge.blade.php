@props(['value', 'type' => 'state'])

@php
    // Palet badge mengikuti bahasa desain akun: warna solid datar, teks kontras.
    // Umpan pemilik 7 Des: badge lebih tentera — ikon per jenis, pill penuh,
    // ring tipis di dalam biar badge terang tidak luntur di atas kartu putih.
    $state = [
        'Crush' => ['bg' => '#F48FB1', 'text' => '#212121', 'icon' => 'heart-fill', 'ring' => 'rgba(0,0,0,.12)'],
        'MVP' => ['bg' => '#167A3D', 'text' => '#FFFFFF', 'icon' => 'star-fill', 'ring' => 'rgba(255,255,255,.22)'],
        'Ex' => ['bg' => '#64B5F6', 'text' => '#212121', 'icon' => 'clock', 'ring' => 'rgba(0,0,0,.12)'],
        'ONS' => ['bg' => '#FFB74D', 'text' => '#212121', 'icon' => 'moon', 'ring' => 'rgba(0,0,0,.12)'],
        'Blocked' => ['bg' => '#9E2B25', 'text' => '#FFFFFF', 'icon' => 'lock-fill', 'ring' => 'rgba(255,255,255,.22)'],
        'Grace' => ['bg' => '#FFD54F', 'text' => '#212121', 'icon' => 'hourglass-split', 'ring' => 'rgba(0,0,0,.12)'],
        // Akun staf (tanpa state pelanggan) — tampil sebagai badge role, bukan teks mentah.
        'Super Admin' => ['bg' => '#26222F', 'text' => '#FFFFFF', 'icon' => 'shield-check', 'ring' => 'rgba(255,255,255,.22)'],
        'Admin' => ['bg' => '#ECECF1', 'text' => '#26222F', 'icon' => 'user', 'ring' => 'rgba(38,34,47,.18)'],
    ];
    $tier = [
        'MVP Classic' => ['bg' => '#EEEEEE', 'text' => '#555555', 'icon' => 'tag-fill', 'ring' => 'rgba(0,0,0,.08)'],
        'MVP Silver' => ['bg' => '#B0BEC5', 'text' => '#212121', 'icon' => 'shield-check', 'ring' => 'rgba(0,0,0,.12)'],
        'MVP Gold' => ['bg' => '#FFC107', 'text' => '#212121', 'icon' => 'trophy', 'ring' => 'rgba(0,0,0,.12)'],
        'MVP Platinum' => ['bg' => '#0277BD', 'text' => '#FFFFFF', 'icon' => 'sparkles', 'ring' => 'rgba(255,255,255,.22)'],
        // Sócio = jenjang harga mitra. Ramp monokrom ink: makin tinggi jenjang,
        // makin pekat — satu program, empat rung.
        'Sócio Classic' => ['bg' => '#ECECF1', 'text' => '#26222F', 'icon' => 'tag-fill', 'ring' => 'rgba(38,34,47,.14)'],
        'Sócio Silver' => ['bg' => '#B0BEC5', 'text' => '#212121', 'icon' => 'trophy', 'ring' => 'rgba(0,0,0,.12)'],
        'Sócio Gold' => ['bg' => '#6E6879', 'text' => '#FFFFFF', 'icon' => 'trophy', 'ring' => 'rgba(255,255,255,.24)'],
        'Sócio Platinum' => ['bg' => '#26222F', 'text' => '#FFFFFF', 'icon' => 'sparkles', 'ring' => 'rgba(255,255,255,.24)'],
    ];
    $map = $type === 'tier' ? $tier : $state;
    $meta = $map[$value] ?? ['bg' => '#F1F0F4', 'text' => '#555555', 'icon' => null, 'ring' => 'rgba(38,34,47,.14)'];
    $icon = $meta['icon'] ?? ($type === 'tier' ? 'trophy' : null);
@endphp

<span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold tracking-[0.01em]"
      style="background:{{ $meta['bg'] }};color:{{ $meta['text'] }};box-shadow:inset 0 0 0 1px {{ $meta['ring'] }};">
    @if ($icon)
        <x-dynamic-component :component="'icons.'.$icon" width="10" height="10" />
    @endif
    {{ $value }}
</span>
