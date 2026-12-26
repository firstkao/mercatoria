<?php

namespace App\Console\Commands;

use App\Models\Cart;
use App\Models\CartReminder;
use App\Models\User;
use App\Notifications\CartReminderNotification;
use App\Services\User\UserNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class SendCartReminders extends Command
{
    protected $signature = 'cart:send-reminder';

    protected $description = 'Kirim pengingat keranjang 1 produk/jam via Bell + Email info@ (PRD 16.3)';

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
                continue;
            }

            $itemCount = $cartItems->count();

            // Rate limit: 1 jam jika banyak item, 1 hari jika hanya 1 item.
            $cooldown = $itemCount <= 1 ? now()->subDay() : now()->subHour();
            $lastReminder = CartReminder::where('user_id', $userId)
                ->latest('created_at')
                ->first();

            if ($lastReminder && $lastReminder->created_at->gt($cooldown)) {
                continue;
            }

            // Reset round jika 24 jam sejak reminder pertama di round ini.
            $firstInRound = CartReminder::where('user_id', $userId)
                ->where('created_at', '>', now()->subDay())
                ->oldest('created_at')
                ->first();

            $remindedProductIds = CartReminder::where('user_id', $userId)
                ->where('created_at', '>', now()->subDay())
                ->pluck('product_id')
                ->toArray();

            // Jika semua item sudah di-remind dalam 24 jam terakhir, reset round.
            $cartProductIds = $cartItems->pluck('product_id')->toArray();
            $allReminded = count(array_intersect($cartProductIds, $remindedProductIds)) === count($cartProductIds);

            if ($allReminded && count($cartProductIds) > 0) {
                // Round selesai — tunggu 24 jam dari reminder pertama.
                if ($firstInRound && $firstInRound->created_at->gt(now()->subDay())) {
                    continue;
                }
                // Reset: hapus reminder lama untuk mulai round baru.
                CartReminder::where('user_id', $userId)->delete();
                $remindedProductIds = [];
            }

            // Cari item berikutnya yang belum di-remind.
            $nextItem = $cartItems->first(function (Cart $cart) use ($remindedProductIds) {
                return ! in_array($cart->product_id, $remindedProductIds, true);
            });

            if (! $nextItem || ! $nextItem->product) {
                continue;
            }

            $totalQty = (int) Cart::where('user_id', $userId)->sum('qty');

            $productName = $nextItem->product->name ?? 'Produk';
            $notifications->notify($user, 'cart_reminder', $productName.' masih di keranjangmu', '/cart');
            Notification::send($user, new CartReminderNotification($totalQty, $nextItem->product));
            CartReminder::create([
                'user_id' => $userId,
                'product_id' => $nextItem->product_id,
            ]);

            $this->line('Reminder terkirim ke user #'.$userId.' (product #'.$nextItem->product_id.')');
        }

        return self::SUCCESS;
    }
}