<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Laporan penjualan + filter tanggal + chart
     */
    public function index(Request $request): View
    {
        $from = $request->filled('from')
            ? Carbon::parse($request->from)->startOfDay()
            : Carbon::now()->startOfMonth();

        $to = $request->filled('to')
            ? Carbon::parse($request->to)->endOfDay()
            : Carbon::now()->endOfDay();

        // Filter tanggal terbalik (from > to) tidak boleh merusak grafik: dibalik
        // rapi (jam dipertahankan pola start/endOfDay), bukan ditampilkan sebagai
        // dua titik tanggal aneh oleh range() yang menerima batas negatif.
        if ($from->isAfter($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $verified = fn () => Payment::where('status', Payment::STATUS_VERIFIED)
            ->whereBetween('created_at', [$from, $to]);

        $totalDp = (clone $verified())->where('type', Payment::TYPE_DP)->sum('amount');
        $totalSettlement = (clone $verified())->where('type', Payment::TYPE_SETTLEMENT)->sum('amount');
        $totalPenjualan = Order::where('status', 'selesai')
            ->whereBetween('created_at', [$from, $to])
            ->sum('total');

        // Breakdown kartu atas (umpan pemilik: perhitungan terasa rancu) —
        // beri konteks jumlah order per komponen supaya hubungan antar kartu jelas.
        $dpCount = (clone $verified())->where('type', Payment::TYPE_DP)->distinct('order_id')->count('order_id');
        $settlementCount = (clone $verified())->where('type', Payment::TYPE_SETTLEMENT)->distinct('order_id')->count('order_id');
        $fullCount = (clone $verified())->where('type', Payment::TYPE_FULL)->distinct('order_id')->count('order_id');
        $totalFull = (clone $verified())->where('type', Payment::TYPE_FULL)->sum('amount');
        $dendaCount = (clone $verified())->where('type', Payment::TYPE_PENALTY)->distinct('order_id')->count('order_id');

        $selesaiQuery = Order::where('status', 'selesai')->whereBetween('created_at', [$from, $to]);
        $selesaiCount = (clone $selesaiQuery)->count();
        $selesaiDp = (clone $selesaiQuery)->where('scheme', 'dp')->count();

        $outstandingRows = Order::where('scheme', 'dp')
            ->whereNotIn('status', ['selesai', 'pembayaran_gagal', 'dana_dikembalikan', 'hangus', 'hangus_permanen'])
            ->whereBetween('created_at', [$from, $to])
            ->withSum(['payments as paid_amount' => fn ($q) => $q
                ->where('status', Payment::STATUS_VERIFIED)
                ->whereIn('type', [Payment::TYPE_DP, Payment::TYPE_SETTLEMENT, Payment::TYPE_FULL])], 'amount')
            ->get();
        $outstanding = $outstandingRows->sum(fn (Order $order) => max(0, (float) $order->total - (float) $order->paid_amount));
        $outstandingCount = $outstandingRows
            ->filter(fn (Order $o) => (float) $o->paid_amount < (float) $o->total)
            ->count();

        // Umpan pemilik 5 Des: kartu diperluas jadi 9 (grid 3×3) — uang masuk,
        // nilai & piutang, kejadian luar biasa. Hangus diganti basis order
        // (nilai order yang hangus di periode ini) karena order hangus nyaris
        // tidak punya pembayaran terverifikasi — definisi lama selalu Rp 0.
        $hangusQuery = Order::whereIn('status', ['hangus', 'hangus_permanen'])
            ->whereNotNull('hangus_at')
            ->whereBetween('hangus_at', [$from, $to]);
        $hangus = (clone $hangusQuery)->sum('total');
        $hangusCount = (clone $hangusQuery)->count();

        // Dana dikembalikan = uang keluar (refund selesai), per tanggal selesai refund.
        $refundQuery = \App\Models\Refund::query()
            ->where('status', \App\Models\Refund::STATUS_COMPLETED)
            ->whereBetween('completed_at', [$from, $to]);
        $totalRefund = (clone $refundQuery)->sum('amount');
        $refundCount = (clone $refundQuery)->count();

        // Volume: semua order dibuat di periode (semua status).
        $orderCount = Order::whereBetween('created_at', [$from, $to])->count();

        $dendaDiterima = (clone $verified())->where('type', Payment::TYPE_PENALTY)->sum('amount');

        // Data chart sesuai filter
        $chartData = $this->getChartData($from, $to);

        return view('admin.reports.index', [
            'totalDp' => $totalDp,
            'totalSettlement' => $totalSettlement,
            'totalPenjualan' => $totalPenjualan,
            'dpCount' => $dpCount,
            'settlementCount' => $settlementCount,
            'selesaiCount' => $selesaiCount,
            'selesaiDp' => $selesaiDp,
            'outstanding' => $outstanding,
            'outstandingCount' => $outstandingCount,
            'hangus' => $hangus,
            'hangusCount' => $hangusCount,
            'dendaDiterima' => $dendaDiterima,
            'dendaCount' => $dendaCount,
            'totalFull' => $totalFull,
            'fullCount' => $fullCount,
            'totalRefund' => $totalRefund,
            'refundCount' => $refundCount,
            'orderCount' => $orderCount,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'chartData' => $chartData,
        ]);
    }

    /**
     * Export CSV (support filter tanggal)
     */
    public function export(Request $request): StreamedResponse
    {
        $from = $request->filled('from') ? Carbon::parse($request->from)->startOfDay() : null;
        $to = $request->filled('to') ? Carbon::parse($request->to)->endOfDay() : null;

        return response()->streamDownload(function () use ($from, $to) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['no_order', 'status', 'scheme', 'total', 'tagihan_web', 'created_at']);

            $query = Order::query()->orderBy('id');

            if ($from && $to) {
                $query->whereBetween('created_at', [$from, $to]);
            }

            $query->chunk(500, function ($orders) use ($out) {
                foreach ($orders as $order) {
                    fputcsv($out, [
                        $order->no_order,
                        $order->status,
                        $order->scheme,
                        $order->total,
                        $order->tagihan_web,
                        $order->created_at,
                    ]);
                }
            });

            fclose($out);
        }, 'laporan-penjualan-'.now()->format('Ymd').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Chart data untuk grafik pendapatan
     */
    private function getChartData(Carbon $from, Carbon $to): array
    {
        $rows = Order::query()
            ->whereBetween('created_at', [$from, $to])
            ->whereNotIn('status', [
                'menunggu_pembayaran',
                'pembayaran_gagal',
                'hangus',
                'hangus_permanen',
                'dana_dikembalikan',
            ])
            ->groupByRaw('DATE(created_at)')
            ->selectRaw('DATE(created_at) as date, SUM(total) as revenue')
            ->pluck('revenue', 'date');

        // diffInDays() Carbon 3 mengembalikan float — $to endOfDay (23:59:59.999999)
        // menghasilkan 0.99999 hari dan range(0, 0.99999, 1) melempar ValueError
        // (crash tiap tanggal pertama bulan). Bandingkan startOfDay ke startOfDay.
        $days = (int) $from->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1;

        $data = collect(range(0, $days - 1))->map(function ($i) use ($from, $rows) {
            $date = $from->copy()->addDays($i)->toDateString();

            return [
                'date' => $date,
                'revenue' => (float) ($rows[$date] ?? 0),
            ];
        });

        return $data->values()->all();
    }

    /**
     * Endpoint chart lama (bisa tetap dipertahankan kalau masih dipakai di tempat lain)
     */
    public function salesChart(): JsonResponse
    {
        $start = Carbon::today()->subDays(29);

        $rows = Order::query()
            ->where('created_at', '>=', $start)
            ->whereNotIn('status', ['menunggu_pembayaran', 'pembayaran_gagal', 'hangus', 'hangus_permanen', 'dana_dikembalikan'])
            ->groupByRaw('DATE(created_at)')
            ->selectRaw('DATE(created_at) as date, SUM(total) as revenue')
            ->pluck('revenue', 'date');

        $data = collect(range(29, 0))
            ->map(function (int $ago) use ($rows) {
                $date = Carbon::today()->subDays($ago)->toDateString();

                return [
                    'date' => $date,
                    'revenue' => (float) ($rows[$date] ?? 0),
                ];
            })
            ->values();

        return response()->json($data);
    }
}
