@props(['status', 'size' => 'sm'])

@php
    $palette = [
        'menunggu_pembayaran' => ['#FEF3C7', '#92400E'],
        'ditahan' => ['#FEF3C7', '#92400E'],
        'pembayaran_diterima' => ['#DBEAFE', '#1E40AF'],
        'sedang_diproses' => ['#DBEAFE', '#1E40AF'],
        'sampai_wh_china' => ['#E0E7FF', '#3730A3'],
        'dikirim_ke_indonesia' => ['#E0E7FF', '#3730A3'],
        'bea_cukai' => ['#E0E7FF', '#3730A3'],
        'sampai_wh_indonesia' => ['#E0E7FF', '#3730A3'],
        'menunggu_pelunasan_pengambilan' => ['#FEF3C7', '#92400E'],
        'sedang_dikemas' => ['#DBEAFE', '#1E40AF'],
        'sedang_dikirim' => ['#E0E7FF', '#3730A3'],
        'selesai' => ['#D1FAE5', '#065F46'],
        'pembayaran_gagal' => ['#FEE2E2', '#991B1B'],
        'dana_dikembalikan' => ['#FCE7F3', '#9D174D'],
        'hangus' => ['#FEE2E2', '#991B1B'],
        'hangus_permanen' => ['#FEE2E2', '#991B1B'],
        'menunggu_denda' => ['#FEF3C7', '#92400E'],
        'slot_sold' => ['#FEE2E2', '#991B1B'],
    ];
    $c = $palette[$status] ?? ['#F3F4F6', '#374151'];
    $pad = $size === 'lg' ? 'padding:6px 12px;font-size:14px;' : 'padding:4px 10px;font-size:12px;';
@endphp

<span class="inline-flex items-center" style="border-radius:9999px;{{ $pad }}font-weight:500;background:{{ $c[0] }};color:{{ $c[1] }};">{{ order_status_label($status) }}</span>
