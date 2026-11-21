<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\OrderStatus;
use App\Notifications\OrderStatusChangedNotification;
use App\Services\Order\OrderStatusService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class ExpireUnpaidOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:expire-unpaid';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ubah order yang lewat batas upload bukti bayar (1x24 jam) menjadi Pembayaran Gagal (PRD 17.10)';

    public function handle(OrderStatusService $statuses): int
    {
        $orders = Order::query()
            ->where('status', OrderStatus::MenungguPembayaran->value)
            ->whereNotNull('payment_deadline_at')
            ->where('payment_deadline_at', '<=', now())
            ->get();

        foreach ($orders as $order) {
            try {
                $statuses->changeStatus($order, OrderStatus::PembayaranGagal, 'system', 'Lewat 1x24 jam tanpa bukti bayar valid');
            } catch (\RuntimeException $e) {
                // Status berubah di tengah jalan (mis. bukti diunggah) — lewati, jangan hentikan order lain.
                $this->warn("Lewati {$order->no_order}: {$e->getMessage()}");

                continue;
            }

            // Email dikirim setelah status benar-benar tersimpan, di luar try: kalau
            // mail gagal, jangan sampai dilaporkan sebagai "order dilewati".
            Notification::send(
                $order->user,
                new OrderStatusChangedNotification($order, OrderStatus::PembayaranGagal->value)
            );
        }

        $this->info("{$orders->count()} order berubah menjadi Pembayaran Gagal.");

        return self::SUCCESS;
    }
}
