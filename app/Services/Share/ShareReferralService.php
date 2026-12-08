<?php

namespace App\Services\Share;

use App\Models\CoinTransaction;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ShareClick;
use App\Models\User;
use App\Services\Seo\Ga4EventService;
use App\Services\User\CoinWalletService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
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
     *
     * Pemilik kode Sócio (reseller_status != 'none') TIDAK menerima koin share
     * (PRD §52.3 / v4.21: tanpa koin dari pipa reseller); kliknya tetap
     * tercatat untuk analitik.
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

        // Sócio tidak menerima koin share (PRD §52.3 / v4.21) — berlaku untuk
        // pending/aktif/ditangguhkan (benefit buyer memang disembunyikan untuk
        // ketiga status itu).
        $ownerIsReseller = Customer::query()
            ->where('user_id', $owner->id)
            ->where('reseller_status', '!=', 'none')
            ->exists();

        DB::transaction(function () use ($owner, $ownerIsReseller, $product, $ip, $country, $ga4) {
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

            if ($ownerIsReseller) {
                // Sócio: klik tercatat (analitik), tapi tanpa koin.
                $ga4->track('share_reward_skipped_reseller', ['product_slug' => $product->slug]);

                return;
            }

            // Akun yang belum verifikasi email tidak menerima benefit (keputusan
            // pemilik 8 Des 2026: “belum verif = tidak bisa ngapa-ngapain”) —
            // koin share baru mengalir setelah verifikasi. Klik tetap tercatat.
            if (! $owner->hasVerifiedEmail()) {
                $ga4->track('share_reward_skipped_unverified', ['product_slug' => $product->slug]);

                return;
            }

            if (! (bool) setting('share_restrict_id_only', true) || $country === 'ID') {
                // Cap harian per pemilik kode (temuan audit run-1 share-mint.
                // uncapped-credit-per-owner): farming IP rotasi/IPv6 prefix tidak
                // boleh minta koin tanpa batas. Cache::add+increment atomik — dua
                // klik serentak tidak bisa lolos berduaan. 100 event/hari jauh di
                // atas pemakaian normal, jauh di bawah ekonomi farm; bisa diatur
                // via settings coin_share_daily_cap.
                $cap = max(0, (int) setting('coin_share_daily_cap', 100));

                if ($cap > 0) {
                    $capKey = 'share_credits:'.$owner->id.':'.now()->format('Y-m-d');
                    Cache::add($capKey, 0, now()->endOfDay());

                    if (Cache::increment($capKey) > $cap) {
                        $ga4->track('share_reward_skipped_daily_cap', [
                            'product_slug' => $product->slug,
                        ]);

                        return;
                    }
                }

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
