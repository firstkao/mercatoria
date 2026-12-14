<?php

namespace App\Console\Commands;

use App\Models\Game;
use App\Models\Product;
use App\Models\User;
use App\Notifications\GameUpdateNotification;
use App\Services\Order\ShippingCalculatorService;
use Carbon\Carbon;
use Illuminate\Cache\Repository;
use Illuminate\Console\Command;

class CrmGameUpdates extends Command
{
    /**
     * CRM mingguan: "minggu ini game X dapat update" → email ke SEMUA customer
     * terverifikasi (crush/MVP/ONS/Sócio — role customer; admin & super_admin
     * TIDAK diemail, umpan pemilik 14 Des).
     *
     * Isi email: grid produk baru (foto, nama, harga final PRD 47.11) per game.
     * Dedup via cache last-run: jendela = sejak pengiriman sukses terakhir,
     * maksimal game_update_days — jadi kloter import pun masuk, tanpa dobel.
     *
     * @var string
     */
    protected $signature = 'crm:game-updates
        {--dry-run : Perlihatkan game & produk yang akan dikirim, tanpa mengirim}';

    protected $description = 'CRM mingguan: email produk baru per game ke semua customer terverifikasi (admin/super_admin dikecualikan)';

    private const CACHE_KEY = 'crm_game_updates_last_run';

    public function handle(ShippingCalculatorService $shipping, Repository $cache): int
    {
        $days = max(1, (int) setting('game_update_days', 7));
        $lastRun = $cache->get(self::CACHE_KEY);
        $since = $lastRun ? Carbon::parse($lastRun) : now()->subDays($days);

        // Hanya produk yang tayang (is_active) — draft & penghapusan bukan "update".
        $products = Product::query()
            ->where('is_active', true)
            ->whereNotNull('game_id')
            ->where('created_at', '>=', $since)
            ->with(['game', 'variants'])
            ->orderBy('game_id')
            ->get();

        if ($products->isEmpty()) {
            $this->info('Tidak ada produk baru sejak '.$since->translatedFormat('d M Y H:i').' — tidak ada email.');

            return self::SUCCESS;
        }

        $byGame = $products->groupBy('game_id');
        $recipients = User::query()
            ->where('role', 'customer')
            ->whereNotNull('email_verified_at')
            ->pluck('email')
            ->count();

        if ($this->option('dry-run')) {
            $this->info("DRY-RUN — jendela sejak {$since->translatedFormat('d M Y H:i')} | penerima: {$recipients} customer terverifikasi.");
            foreach ($byGame as $gameId => $items) {
                $game = $items->first()->game;
                $this->line("  {$game->name}: {$items->count()} produk");
                foreach ($items->take(5) as $product) {
                    $this->line("    - {$product->name} (".format_rp($shipping->displayPriceIdr($product)).')');
                }
                if ($items->count() > 5) {
                    $this->line('    ... +'.($items->count() - 5).' lagi');
                }
            }

            return self::SUCCESS;
        }

        $sentGames = 0;
        $sentEmails = 0;
        foreach ($byGame as $gameId => $items) {
            /** @var Game $game */
            $game = $items->first()->game;

            $payload = $items->map(fn (Product $product) => [
                'name' => (string) $product->name,
                'image_url' => $product->image_path ? asset('storage/'.$product->image_path) : null,
                'price_idr' => $shipping->displayPriceIdr($product),
            ])->all();

            // Kirim per pelanggan (varibael {{nama_user}} personal per email).
            User::query()
                ->where('role', 'customer')
                ->whereNotNull('email_verified_at')
                ->chunkById(200, function ($users) use ($game, $payload, &$sentEmails): void {
                    foreach ($users as $user) {
                        $user->notify(new GameUpdateNotification($game->name, route('catalog.game', $game->slug), $payload));
                        $sentEmails++;
                    }
                });

            $sentGames++;
            $this->line("  {$game->name}: {$items->count()} produk → {$sentEmails} email kumulatif");
        }

        $cache->forever(self::CACHE_KEY, now()->toIso8601String());

        $this->info("Selesai — {$sentGames} game update, {$sentEmails} email terkirim ({$recipients} penerima/game).");

        return self::SUCCESS;
    }
}
