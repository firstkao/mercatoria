@props(['status', 'size' => 'sm'])

@php
    // Empat keluarga warna sistem (DESIGN.md): warning amber, info link,
    // success-frontend, danger — tinta yang sama dengan sisa halaman user.
    // Semua tahap "sedang bergerak" memakai satu keluarga link; pembeda antar
    // tahap ada di label, bukan di hue.
    $palette = [
        'menunggu_pembayaran' => ['#FEF3C7', '#92400E'],
        'ditahan' => ['#FEF3C7', '#92400E'],
        'menunggu_pelunasan_pengambilan' => ['#FEF3C7', '#92400E'],
        'menunggu_denda' => ['#FEF3C7', '#92400E'],
        'pembayaran_diterima' => ['#EAF4FA', '#0C6FA6'],
        'sedang_diproses' => ['#EAF4FA', '#0C6FA6'],
        'sedang_dikemas' => ['#EAF4FA', '#0C6FA6'],
        'sampai_wh_china' => ['#EAF4FA', '#0C6FA6'],
        'dikirim_ke_indonesia' => ['#EAF4FA', '#0C6FA6'],
        'bea_cukai' => ['#EAF4FA', '#0C6FA6'],
        'sampai_wh_indonesia' => ['#EAF4FA', '#0C6FA6'],
        'sedang_dikirim' => ['#EAF4FA', '#0C6FA6'],
        'selesai' => ['#EAF6EE', '#167A3D'],
        'pembayaran_gagal' => ['#FFF5F5', '#9E2B25'],
        'hangus' => ['#FFF5F5', '#9E2B25'],
        'hangus_permanen' => ['#FFF5F5', '#9E2B25'],
        'slot_sold' => ['#FFF5F5', '#9E2B25'],
        // Dana kembali = kondisi final yang netral — bukan sukses, bukan gagal.
        'dana_dikembalikan' => ['#ECECF1', '#555555'],
    ];
    $c = $palette[$status] ?? ['#F1F0F4', '#555555'];
    $pad = $size === 'lg' ? 'padding:6px 12px;font-size:14px;' : 'padding:4px 10px;font-size:12px;';
@endphp

<span class="inline-flex items-center" style="border-radius:9999px;{{ $pad }}font-weight:500;background:{{ $c[0] }};color:{{ $c[1] }};">{{ order_status_label($status) }}</span>
