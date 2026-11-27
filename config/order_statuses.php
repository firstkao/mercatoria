<?php

/*
|--------------------------------------------------------------------------
| Mapping Status Order (PRD 18) — SATU sumber label + warna
|--------------------------------------------------------------------------
| Dipakai helper order_status_label()/order_status_color(), enum
| OrderStatus::label(), dan komponen <x-order-status-badge>.
| color = kelas Tailwind badge (Design Spec).
*/

return [
    'menunggu_pembayaran' => ['label' => 'Menunggu Pembayaran', 'color' => 'bg-[#FEF3C7] text-[#92400E]'],
    'ditahan' => ['label' => 'Menunggu Verifikasi', 'color' => 'bg-[#FEF3C7] text-[#92400E]'],
    'pembayaran_diterima' => ['label' => 'Pembayaran Diterima', 'color' => 'bg-[#DBEAFE] text-[#1E40AF]'],
    'sedang_diproses' => ['label' => 'Sedang Diproses', 'color' => 'bg-[#DBEAFE] text-[#1E40AF]'],
    'sampai_wh_china' => ['label' => 'Sampai WH China', 'color' => 'bg-[#E0E7FF] text-[#3730A3]'],
    'dikirim_ke_indonesia' => ['label' => 'Dikirim ke Indonesia', 'color' => 'bg-[#E0E7FF] text-[#3730A3]'],
    'bea_cukai' => ['label' => 'Bea Cukai', 'color' => 'bg-[#E0E7FF] text-[#3730A3]'],
    'sampai_wh_indonesia' => ['label' => 'Sampai WH Indonesia', 'color' => 'bg-[#E0E7FF] text-[#3730A3]'],
    'menunggu_pelunasan_pengambilan' => ['label' => 'Menunggu Pelunasan & Pengambilan', 'color' => 'bg-[#FEF3C7] text-[#92400E]'],
    'sedang_dikemas' => ['label' => 'Sedang Dikemas', 'color' => 'bg-[#DBEAFE] text-[#1E40AF]'],
    'sedang_dikirim' => ['label' => 'Sedang Dikirim', 'color' => 'bg-[#E0E7FF] text-[#3730A3]'],
    'selesai' => ['label' => 'Selesai', 'color' => 'bg-[#D1FAE5] text-[#065F46]'],
    'pembayaran_gagal' => ['label' => 'Pembayaran Gagal', 'color' => 'bg-[#FEE2E2] text-[#991B1B]'],
    'dana_dikembalikan' => ['label' => 'Dana Dikembalikan', 'color' => 'bg-[#FCE7F3] text-[#9D174D]'],
    'hangus' => ['label' => 'Hangus', 'color' => 'bg-[#FEE2E2] text-[#991B1B]'],
    'menunggu_denda' => ['label' => 'Menunggu Denda', 'color' => 'bg-[#FEF3C7] text-[#92400E]'],
    'hangus_permanen' => ['label' => 'Hangus Permanen', 'color' => 'bg-[#FEE2E2] text-[#991B1B]'],
    'slot_sold' => ['label' => 'Slot Sold', 'color' => 'bg-[#FEE2E2] text-[#991B1B]'],
    'unknown' => ['label' => 'Tidak Diketahui', 'color' => 'bg-paper text-ink/70'],
];
