<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartReminder;
use App\Models\User;
use App\Notifications\CartReminderNotification;
use App\Services\Order\ShippingCalculatorService;
use App\Services\User\UserNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class CartAbandonmentController extends Controller
{
    public function __construct(private ShippingCalculatorService $shipping) {}

    public function index(Request $request): View
    {
        $hours = (int) setting('cart_abandoned_hours', 24);
        $threshold = now()->subHours($hours);

        $query = Cart::query()
            ->whereNotNull('user_id')
            ->with(['user', 'product', 'variant'])
            ->where('updated_at', '<', $threshold);

        if ($request->filled('q')) {
            $q = $request->input('q');
            $query->whereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"));
        }

        $period = $request->input('period', 'all');
        if (in_array($period, ['1', '3', '7'], true)) {
            $query->where('updated_at', '>=', now()->subDays((int) $period));
        }

        $followedUpIds = CartReminder::whereNotNull('followed_up_at')->pluck('user_id')->flip();

        $status = $request->input('status', 'all');
        $grouped = $query->get()->groupBy('user_id');

        $rows = collect();
        foreach ($grouped as $userId => $lines) {
            $followed = $followedUpIds->has($userId);

            if ($status === 'abandoned' && $followed) {
                continue;
            }
            if ($status === 'followed_up' && ! $followed) {
                continue;
            }

            $total = 0.0;
            foreach ($lines as $line) {
                $line->setAttribute('final_price', $this->shipping->calculateItemShipping($line->product, $line->variant)['final_price_bersih']);
                $total += $line->final_price * $line->qty;
            }

            $rows->push([
                'user' => $lines->first()->user,
                'item_count' => $lines->sum('qty'),
                'total' => $total,
                'last_updated' => $lines->max('updated_at'),
                'followed_up' => $followed,
                'lines' => $lines,
            ]);
        }

        $rows = $rows->sortByDesc('last_updated')->values();

        return view('admin.cart-abandonments.index', [
            'rows' => $rows,
            'summary' => [
                'total' => Cart::query()->whereNotNull('user_id')->where('updated_at', '<', $threshold)->distinct('user_id')->count('user_id'),
                'week' => Cart::query()->whereNotNull('user_id')->whereBetween('updated_at', [now()->subDays(7), $threshold])->distinct('user_id')->count('user_id'),
                'value' => $this->abandonedValue($threshold),
            ],
            'hours' => $hours,
            'filters' => $request->only(['q', 'period', 'status']),
        ]);
    }

    public function remind(User $user): RedirectResponse
    {
        $itemCount = (int) Cart::where('user_id', $user->id)->sum('qty');

        if ($itemCount === 0) {
            return back()->with('error', 'Keranjang user sudah kosong.');
        }

        // Ambil item keranjang untuk menampilkan nama produk di bell
        $cartItems = Cart::where('user_id', $user->id)->with('product')->get();
        $productName = $cartItems->first()?->product?->name ?? 'Item';

        app(UserNotificationService::class)->notify($user, 'cart_reminder', "{$productName} masih di keranjangmu", '/cart');
        Notification::send($user, new CartReminderNotification($itemCount));
        // Mengirim pengingat sekaligus dianggap penanganan — tandai sebagai follow-up
        // supaya user tidak muncul lagi sebagai "butuh tindakan".
        CartReminder::markFollowedUp($user->id);

        return back()->with('status', "Reminder dikirim ke {$user->name} ({$user->email}).");
    }

    public function expire(User $user): RedirectResponse
    {
        $count = Cart::where('user_id', $user->id)->count();
        Cart::where('user_id', $user->id)->delete();

        return back()->with('status', "{$count} item keranjang {$user->name} dihapus.");
    }

    private function abandonedValue(\DateTimeInterface $threshold): float
    {
        $total = 0.0;

        Cart::query()
            ->whereNotNull('user_id')
            ->with(['product', 'variant'])
            ->where('updated_at', '<', $threshold)
            ->get()
            ->each(function (Cart $c) use (&$total): void {
                $total += $this->shipping->calculateItemShipping($c->product, $c->variant)['final_price_bersih'] * $c->qty;
            });

        return $total;
    }
}