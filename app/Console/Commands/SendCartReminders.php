<?php

namespace App\Console\Commands;

use App\Models\Cart;
use App\Models\CartReminder;
use App\Models\User;
use App\Notifications\CartReminderNotification;
use App\Services\User\UserNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/**
 * PRD 16.3 - Pengingat Keranjang
 * 
 * 3 kasus yang didukung:
 * 
 * CASE A: 1 produk di cart → 1 reminder/hari via Bell + Email,
 *          terus berjalan sampai produk dihapus dari cart.
 * 
 * CASE B: 2 produk (A, B) di cart → 1 reminder per product per hari
 *          dengan jeda 1 jam. Jam pertama produk A, jam kedua produk B.
 *          terus berjalan sampai produknya hilang di cart.
 * 
 * CASE C: Banyak produk sama cara CASE B, terus berjalan sampai produknya hilang.
 * 
 * Prinsip kerja per-command invocation (jalankan per-jam via scheduler):
 * - Setiap kali dijalankan, cari 1 produk berikutnya yang belum di-remind hari ini
 *   dan kirim reminder untuk produk tersebut.
 * - Antara reminder satu produk ke produk selanjutnya ada jeda 1 jam (dijamin
 *   karena scheduler menjalankan per-jam: `0 * * * *`).
 * - Setiap product hanya diberi 1 reminder per hari (diperinci di tabel cart_reminders).
 * - Jika semua produk sudah di-remind hari ini, round akan reset setelah 24 jam
 *   dari reminder pertama, dan mulai dari produk pertama lagi esok hari.
 */

class SendCartReminders extends Command
{
    protected $signature = 'cart:send-reminder';

    protected $description = 'Kirim 1 pengingat keranjang per-produk per-hari dengan jeda 1 jam (PRD 16.3)';

    public function handle(UserNotificationService $notifications): int
    {
        $userIds = Cart::query()->distinct()->pluck('user_id');

        foreach ($userIds as $userId) {
            $user = User::find($userId);

            if (! $user) {
                continue;
            }

            $cartItems = Cart::where('user_id', $userId)->with('product')->get();

            if ($cartItems->isEmpty()) {
                // Hapus data reminder lama kalau keranjang kosong.
                CartReminder::where('user_id', $userId)->delete();
                continue;
            }

            // Ambil product_id yang sudah di-remind hari ini (dari tengah malam).
            $startOfDay = (new \DateTime())->format('Y-m-d') . ' 00:00:00';
            $remindedToday = CartReminder::where('user_id', $userId)
                ->whereRaw("created_at >= '$startOfDay'")
                ->pluck('product_id')
                ->toArray();

            // Filter hanya produk di cart yang BELUM di-remind hari ini.
            $itemsUnreminded = $cartItems->filter(function (Cart $cart) use ($remindedToday) {
                return ! in_array($cart->product_id, $remindedToday, true);
            });

            if ($itemsUnreminded->isEmpty()) {
                // Semua produk di cart sudah di-remind hari ini.
                // Cek apakah round sudah berjalan 24 jam dari reminder pertama hari ini.
                $firstToday = CartReminder::where('user_id', $userId)
                    ->whereRaw("created_at >= '$startOfDay'")
                    ->oldest('created_at')
                    ->first();

                if ($firstToday && $firstToday->created_at > now()->subDay()) {
                    // Masih dalam window 24 jam, lewati (akan cek lagi esok hari).
                    continue;
                }
                // Round sudah lewat 24 jam, reset: hapus semua reminder hari ini
                // agar bisa mulai dari awal esok hari.
                CartReminder::where('user_id', $userId)
                    ->whereRaw("created_at >= '$startOfDay'")
                    ->delete();
                // Setelah delete, lanjutkan proses di bawah untuk kirim produk pertama.
                // Karena record sudah dihapus, $remindedToday akan effectivelly kosong
                // untuk perhitan di bawah, sehingga produk pertama akan ikut terkirim.
            }

            // Ambil produk pertama yang belum di-remind (atau semua jika tadi reset).
            // Command hanya mengirim 1 reminder per invocation sesuai desain scheduler per-jam.
            $nextItem = $itemsUnreminded->first();

            if (! $nextItem || ! $nextItem->product) {
                continue;
            }

            $product = $nextItem->product;
            $productName = $product->name ?? 'Produk';
            $totalQty = (int) Cart::where('user_id', $userId)->sum('qty');

            // Kirim notification
            $notifications->notify($user, 'cart_reminder', $productName.' masih di keranjangmu', '/cart');
            Notification::send($user, new CartReminderNotification($totalQty, $product));

            // Catat di tabel cart_reminders
            CartReminder::create([
                'user_id' => $userId,
                'product_id' => $product->id,
                'followed_up_at' => now(),
            ]);

            $this->line("Reminder terkirim ke user #{$userId}: {$productName} (product #{$product->id})");
        }

        return self::SUCCESS;
    }
}