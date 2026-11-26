<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ShareController extends Controller
{
    /**
     * PRD 9.5: share link produk berhadiah koin.
     *
     * Koin TIDAK diberikan di sini — koin diberikan ke pemilik kode referral
     * saat pengunjung membuka `?ref={kode}` (lihat ShareReferralService).
     * POST ini hanya pintu untuk sharer mengambil link referral-nya:
     * redirect ke halaman produk dengan kode ref milik sharer.
     */
    public function store(Request $request, Product $product): RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        return redirect()->to(route('product.show', [
            $product->game->slug,
            $product->slug,
            'ref' => $user->referral_code,
        ]));
    }
}
