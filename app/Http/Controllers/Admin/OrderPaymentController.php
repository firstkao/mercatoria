<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\InvalidOrderTransitionException;
use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Payment;
use App\Models\Refund;
use App\Notifications\PaymentRejectedNotification;
use App\Services\Order\LatePenaltyService;
use App\Services\Order\OrderStatusService;
use App\Services\Product\SoldCountService;
use App\Services\Seo\Ga4EventService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class OrderPaymentController extends Controller
{
    public function __construct(private OrderStatusService $statuses) {}

    public function verify(Request $request, Order $order, Payment $payment): RedirectResponse
    {
        $this->guard($order, $payment);

        if ($blocked = $this->pendingRefundMessage($order)) {
            return back()->with('error', $blocked);
        }

        // Order yang sudah gagal (mis. slot Split Box diambil user lain) tidak boleh masuk
        // Pembayaran Diterima, tapi uang yang sudah ditransfer tetap harus tercatat sebagai
        // pembayaran terverifikasi supaya refund punya dasar.
        $orderAlreadyFailed = $order->status === OrderStatus::PembayaranGagal->value;
        $statusBlocked = null;

        DB::transaction(function () use ($request, $order, $payment, $orderAlreadyFailed, &$statusBlocked) {
            $payment->update([
                'status' => Payment::STATUS_VERIFIED,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);

            if ($payment->type === Payment::TYPE_PENALTY) {
                // PRD 51.1: denda terverifikasi → Menunggu Pelunasan & Pengambilan (timer CO baru).
                // Race vs cron `orders:expire-penalties`: order bisa sudah kembali ke Hangus
                // saat admin klik verifikasi. markPaid() akan melempar transisi tidak sah
                // (Hangus tidak bisa langsung ke Pelunasan) sebagai 500 — cegah: denda
                // tetap terverifikasi (uang masuk nyata), status dipulihkan lewat
                // Buka Kunci via Denda di detail pesanan.
                if ($order->status !== OrderStatus::MenungguDenda->value) {
                    $statusBlocked = 'Denda terverifikasi, tapi order sudah lewat dari Menunggu Denda ('
                        .order_status_label($order->status).'). Pulihkan status lewat tombol Buka Kunci via Denda.';
                } else {
                    app(LatePenaltyService::class)->markPaid($order);
                }
            } elseif (! $orderAlreadyFailed) {
                try {
                    $this->statuses->changeStatus($order, 'pembayaran_diterima', 'admin', 'Bukti bayar diverifikasi');
                } catch (InvalidOrderTransitionException) {
                    // Uang tetap tercatat terverifikasi (fakta uang masuk), tapi status
                    // pesanan tidak bisa langsung pindah (mis. masih menunggu_pembayaran
                    // karena bukti belum diunggah pembeli) — admin diarahkan, bukan 500.
                    $statusBlocked = 'Pembayaran terverifikasi, tapi status pesanan saat ini ('
                        .order_status_label($order->status)
                        .') tidak bisa langsung menjadi Pembayaran Diterima. Ubah status dari detail pesanan bila perlu.';
                }

                // PRD 38: pembayaran terverifikasi = purchase (konversi utama).
                app(Ga4EventService::class)->track('purchase', [
                    'transaction_id' => $order->no_order,
                    'value' => (float) $order->tagihan_web,
                    'currency' => 'IDR',
                ]);
            }

            // Keputusan desain: produk terhitung terjual begitu ada pembayaran
            // terverifikasi (bukan nunggu Sedang Diproses). Tipe denda tidak ikut.
            if ($payment->type !== Payment::TYPE_PENALTY) {
                app(SoldCountService::class)->syncForOrder($order);
            }
        });

        AdminLog::record($request->user(), 'update', 'Payment', $payment->id,
            ['status' => Payment::STATUS_PENDING], ['status' => Payment::STATUS_VERIFIED],
            'Verifikasi bukti bayar');

        if ($orderAlreadyFailed) {
            return redirect()->route('office.orders.show', $order->no_order)
                ->with('status', 'Dana tercatat sebagai pembayaran terverifikasi. Pesanan ini sudah gagal, jadi lanjutkan lewat tombol Refund untuk mengembalikan dananya.');
        }

        if ($statusBlocked) {
            return redirect()->route('office.orders.show', $order->no_order)->with('status', $statusBlocked);
        }

        // Keputusan desain: jalur sukses normal jangan senyap — semua aksi lain di halaman
        // ini kasih flash, ini satu-satunya yang diam. Label status dibaca dari order:
        // verifikasi bukti denda misalnya lanjut ke Menunggu Pelunasan, bukan Pembayaran Diterima.
        return redirect()->route('office.orders.show', $order->no_order)
            ->with('status', 'Bukti bayar diverifikasi — pesanan lanjut ke '.order_status_label($order->status).'.');
    }

    public function reject(Request $request, Order $order, Payment $payment): RedirectResponse
    {
        $this->guard($order, $payment);

        if ($blocked = $this->pendingRefundMessage($order)) {
            return back()->with('error', $blocked);
        }

        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        // Order gagal bersifat terminal: bukti boleh ditolak, tapi tidak ada status yang bisa dituju.
        $orderAlreadyFailed = $order->status === OrderStatus::PembayaranGagal->value;

        DB::transaction(function () use ($request, $order, $payment, $data, $orderAlreadyFailed) {
            $payment->update([
                'status' => Payment::STATUS_REJECTED,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
                'reject_reason' => $data['reason'],
            ]);

            // PRD 17.10: tolak → lock reset, user dapat upload ulang dalam 24 jam.
            // Bukti denda: order tetap Menunggu Denda (tidak ada transisi ke Menunggu Pembayaran), user upload ulang.
            if ($payment->type !== Payment::TYPE_PENALTY && ! $orderAlreadyFailed) {
                // Keputusan desain: tolak dobel (order sudah kembali ke
                // menunggu_pembayaran setelah tolak pertama) bukan transisi —
                // skip, jangan 500 (bug yang sama dgn OrderStatusController).
                if ($order->status !== OrderStatus::MenungguPembayaran->value) {
                    $this->statuses->changeStatus($order, 'menunggu_pembayaran', 'admin', 'Bukti bayar ditolak');
                }
            }
        });
        AdminLog::record($request->user(), 'update', 'Payment', $payment->id,
            ['status' => Payment::STATUS_PENDING], ['status' => Payment::STATUS_REJECTED],
            'Tolak bukti bayar');

        // Customer perlu tahu buktinya ditolak beserta alasannya. Order yang sudah
        // pembayaran_gagal dilewati: jalur expire sudah mengirim email
        // order_status_changed untuk order itu, jadi mengirim lagi berarti dua email
        // untuk satu order. Cukup dicatat di AdminLog.
        if (! $orderAlreadyFailed) {
            Notification::send($order->user, new PaymentRejectedNotification($order, $data['reason']));
        }

        // Keputusan desain: jalur sukses normal jangan senyap.
        return redirect()->route('office.orders.show', $order->no_order)
            ->with('status', 'Bukti bayar ditolak — customer dinotifikasi beserta alasannya.');
    }

    /**
     * Order yang sedang menunggu refund tidak boleh diverifikasi maupun ditolak: kalau
     * diverifikasi, barang bisa dikirim padahal dananya sudah diajukan untuk dikembalikan
     * (mis. kloter Split Box ditutup tidak terpenuhi).
     */
    private function pendingRefundMessage(Order $order): ?string
    {
        $hasPendingRefund = $order->refunds()
            ->where('status', Refund::STATUS_REQUESTED)
            ->exists();

        return $hasPendingRefund
            ? 'Pesanan ini sedang menunggu proses refund. Selesaikan atau tolak refundnya dulu di halaman Refund sebelum memproses pembayaran.'
            : null;
    }

    private function guard(Order $order, Payment $payment): void
    {
        abort_unless($payment->order_id === $order->id, 404);
        abort_unless($payment->status === Payment::STATUS_PENDING, 422);
        $expected = $payment->type === Payment::TYPE_PENALTY ? $order->penalty_amount : $order->tagihan_web;
        abort_unless(bccomp($payment->amount, $expected) === 0, 422);
    }
}
