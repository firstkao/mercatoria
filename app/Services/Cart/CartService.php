<?php

namespace App\Services\Cart;

use App\Models\Cart;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;

class CartService
{
    public function add(User $user, Product $product, ?ProductVariant $variant, int $qty): Cart
    {
        $cart = Cart::query()
            ->where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->where('variant_id', $variant?->id)
            ->first();

        // Merge HANYA ke baris biasa. Baris bundel Split Box (punya bundle_group_id /
        // split_box_slot_id) menyimpan kuantitas pilihan picker dengan aturan pasangan
        // slot — menimpanya diam-diam lewat add produk biasa melenceng dari maksud
        // pembeli (qty ganda). Buat baris terpisah; carts tidak punya unique constraint
        // user+produk+varian, jadi baris kedua sah dan checkout tetap revalidasi pair.
        if ($cart && $cart->bundle_group_id === null && $cart->split_box_slot_id === null) {
            $cart->update(['qty' => min(999, $cart->qty + $qty)]);

            return $cart;
        }

        return Cart::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'variant_id' => $variant?->id,
            'qty' => $qty,
        ]);
    }
}
