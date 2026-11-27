<?php

namespace App\Services\Share;

use App\Models\CoinTransaction;
use App\Models\Product;
use App\Models\ShareClick;
use App\Models\User;
use App\Services\Seo\Ga4EventService;
use App\Services\User\CoinWalletService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Stevebauman\Location\Facades\Location;

class ShareReferralService
{
    /**
     * PRD 9.5: share link produk berhadiah koin.
     *
     * Koin dikreditkan ke PEMILIK kode referral saat PENGUNJUNG membuka
     * `?ref={kode}` — 5 koin per IP unik per link, hanya IP Indonesia
     * (bila setting `share_restrict_id_only` aktif). Klik dari IP di luar
     * Indonesia tetap dicatat untuk analitik, tanpa koin.
     */
    public function track(Request $request, Product $product): void
    {
        $code = trim((string) $request->query('ref', ''));

        if ($code === '') {
            return;
        }

        $owner = User::query()->where('referral_code', $code)->first();

        if (! $owner) {
            return;
        }

        $ga4 = app(Ga4EventService::class);

        // PRD 38 share + referral tracking: klik link referral & capture source
        // 1x per session pengunjung.
        $ga4->track('referral_click', ['ref_code' => $code, 'product_slug' => $product->slug]);
        $ga4->track('share_link_click', ['product_slug' => $product->slug]);

        if (! $request->session()->get('ga4_ref_captured')) {
            $request->session()->put('ga4_ref_captured', true);
            $ga4->track('first_visit');
            $ga4->track('referral_source_captured', ['ref_code' => $code]);
        }

        // Share sendiri tidak memberi koin.
        if ($request->user()?->id === $owner->id) {
            return;
        }

        $ip = (string) $request->ip();
        $country = $this->countryOf($ip);

        DB::transaction(function () use ($owner, $product, $ip, $country, $ga4) {
            $alreadyClicked = ShareClick::query()
                ->where('product_id', $product->id)
                ->where('ip_address', $ip)
                ->lockForUpdate()
                ->exists();

            if ($alreadyClicked) {
                return;
            }

            try {
                ShareClick::create([
                    'user_id' => $owner->id,
                    'product_id' => $product->id,
                    'ip_address' => $ip,
                    'country_code' => $country !== '' ? $country : null,
                ]);
            } catch (UniqueConstraintViolationException) {
                // IP sama datang bersamaan — koin cukup diberikan sekali.
                return;
            }

            if (! (bool) setting('share_restrict_id_only', true) || $country === 'ID') {
                app(CoinWalletService::class)->credit(
                    $owner,
                    (int) setting('coin_share', 5),
                    null,
                    CoinTransaction::TYPE_EARNED_SHARE,
                    'Share produk '.$product->slug.' (IP unik pengunjung)'
                );

                $ga4->track('share_reward_granted', [
                    'product_slug' => $product->slug,
                    'coins' => (int) setting('coin_share', 5),
                ]);
            } else {
                // PRD 9.5/38: klik tercatat tapi tanpa koin (non-Indonesia).
                $ga4->track('share_reward_skipped_non_id', ['product_slug' => $product->slug]);
            }
        });
    }

    private function countryOf(string $ip): string
    {
        try {
            return strtoupper((string) (optional(Location::get($ip))->countryCode ?? ''));
        } catch (\Throwable) {
            return '';
        }
    }
}
