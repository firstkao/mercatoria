<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\UpdatePaymentOptionsRequest;
use App\Http\Requests\Frontend\UploadPaymentRequest;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Services\Cart\CheckoutService;
use App\Services\Order\InvoiceDataService;
use App\Services\Order\OrderStatusService;
use App\Services\Order\PaymentProofService;
use App\Services\Seo\Ga4EventService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    /**
     * Riwayat order user (tab Pesanan Saya — PRD 7.16).
     */
    public function index(Request $request): View
    {
        // View dipindah ke frontend/profile (pemilik: folder orders digabung ke profile).
        return view('frontend.profile.index', [
            'orders' => Order::where('user_id', $request->user()->id)
                ->orderByDesc('id')
                ->paginate(20),
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless($this->canAccess($request, $order), 403);

        $order->load(['items.snapshot', 'userVoucher', 'payments', 'statusLogs']);

        // PRD 38: detail order + timeline (timeline selalu dirender di halaman ini).
        $ga4 = app(Ga4EventService::class);
        $ga4->track('view_order_detail', ['no_order' => $order->no_order]);
        $ga4->track('view_order_timeline', ['no_order' => $order->no_order]);

        return view('frontend.order.show', [
            'order' => $order,
            'paymentMethod' => PaymentMethod::where('code', $order->payment_method)->first(),
        ]);
    }

    public function pay(Request $request, Order $order): View
    {
        abort_unless($this->canAccess($request, $order), 403);

        $order->load(['payments']);

        return view('frontend.order.pay', [
            'order' => $order,
            'paymentMethod' => PaymentMethod::where('code', $order->payment_method)->first(),
        ]);
    }

    public function storePayment(UploadPaymentRequest $request, Order $order, PaymentProofService $proofs): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        $proofs->upload($order, $request->file('proof'), $request->user(), app(OrderStatusService::class));

        ActivityLog::record('upload_payment_proof', 'Upload bukti bayar', ['no_order' => $order->no_order]);

        return redirect()->route('orders.show', $order->no_order)
            ->with('status', 'Bukti bayar terkirim. Menunggu verifikasi admin.');
    }

    /**
     * PRD 16.1: fee/platform/skema bisa diganti SESUDAH "Buat Pesanan" —
     * selama order masih menunggu pembayaran dan belum ada bukti bayar.
     */
    public function updatePaymentOptions(UpdatePaymentOptionsRequest $request, Order $order): RedirectResponse
    {
        try {
            $updated = app(CheckoutService::class)->updatePaymentOptions(
                $request->user(),
                $order,
                $request->paymentOptions(),
            );
        } catch (ValidationException $e) {
            return redirect()
                ->route('orders.pay', $order->no_order)
                ->withErrors($e->errors(), 'payment_options')
                ->withInput();
        }

        return redirect()
            ->route('orders.pay', $updated->no_order)
            ->with('status', 'Pilihan pembayaran diperbarui.');
    }

    public function invoice(Request $request, Order $order)
    {
        abort_unless($this->canAccess($request, $order), 403);

        $order->load(['items.snapshot', 'user']);

        // PRD 38: download invoice. Umpan pemilik 4 Des: download oleh user harus masuk
        // /office/activity-logs (label 'Unduh Invoice' sudah lama ada di view-nya, tapi
        // controllernya tak pernah mencatat).
        ActivityLog::record('download_invoice', 'Unduh invoice '.$order->no_order, ['no_order' => $order->no_order]);

        $pdf = Pdf::loadView('frontend.order.invoice', ['order' => $order]
            + app(InvoiceDataService::class)->derived($order))
            ->setPaper('a4');

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$order->no_order.'.pdf"',
        ]);
    }

    /**
     * Receipt versi halaman web (bukan PDF) — alamat pembeli tampil dan bisa
     * disembunyikan lewat toggle sebelum dicetak/disimpan (catatan BE (d)
     * changelog 2026-12-02; PDF invoice selalu tanpa alamat pembeli).
     */
    public function receipt(Request $request, Order $order)
    {
        abort_unless($this->canAccess($request, $order), 403);

        $order->load(['items.snapshot', 'user']);

        return view('frontend.order.receipt', ['order' => $order]
            + app(InvoiceDataService::class)->derived($order));
    }

    private function canAccess(Request $request, Order $order): bool
    {
        $user = $request->user();

        return $user && ($user->id === $order->user_id || $user->isAdmin());
    }
}
