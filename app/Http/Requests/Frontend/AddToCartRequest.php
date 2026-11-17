<?php

namespace App\Http\Requests\Frontend;

use App\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AddToCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'qty' => ['required', 'integer', 'min:1', 'max:999'],
            'tnc' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tnc.accepted' => 'Anda harus menyetujui Syarat & Ketentuan.',
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $product = Product::find($this->input('product_id'));
            $variantId = $this->input('variant_id');

            if ($product && ! $product->is_active) {
                $validator->errors()->add('product_id', 'Produk tidak tersedia.');
            }

            if ($variantId && $product && ! $product->variants()->where('id', $variantId)->exists()) {
                $validator->errors()->add('variant_id', 'Varian bukan milik produk ini.');
            }

            // [FIX] Mengubah TYPE_VARIANT menjadi TYPE_VARIABLE
            if ($product && ! $variantId && $product->type === Product::TYPE_VARIABLE) {
                $validator->errors()->add('variant_id', 'Pilih varian untuk produk ini.');
            }

            // Stok boolean: item 'kosong' tidak bisa dibeli.
            if ($product && $variantId) {
                $variant = $product->variants()->find($variantId);

                if ($variant && $variant->availability !== 'tersedia') {
                    $validator->errors()->add('variant_id', 'Varian ini sedang kosong.');
                }
            } elseif ($product && $product->availability !== 'tersedia') {
                $validator->errors()->add('product_id', 'Stok produk ini sedang kosong.');
            }
        });
    }
}
