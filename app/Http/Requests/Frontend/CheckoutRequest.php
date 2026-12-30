<?php

namespace App\Http\Requests\Frontend;

use App\Models\Cart;
use App\Models\Customer;
use App\Models\Order;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CheckoutRequest extends FormRequest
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
            'cart_item_ids' => ['required', 'array', 'min:1', function (string $attribute, mixed $value, Closure $fail): void {
                $ids = array_unique(array_filter((array) $value, 'is_numeric'));

                if (Cart::whereIn('id', $ids)->count() !== count($ids)) {
                    $fail(__('validation.exists', ['attribute' => $attribute]));
                }
            }],
            'cart_item_ids.*' => ['integer'],
            // 'manual' = kurir (JNE), bukan marketplace; courier wajib ikut.
            'platform' => ['required', 'in:toco,shopee,manual'],
            'courier' => ['nullable', 'required_if:platform,manual', 'in:jne,jnt,lion'],
            // Layanan kurir dari tarif RajaOngkir, format "jne:REG". Hanya kode
            // layanan yang divalidasi di sini — nominalnya dihitung ulang server.
            'shipping_service' => ['nullable', 'required_if:platform,manual', 'string', 'max:32', 'regex:/^[a-z]+:[A-Z0-9<>]+$/'],
            'scheme' => ['required', 'in:fp,dp'],
            'payment_method' => ['nullable', 'in:bca,qris,shopeepay'],
            'discount_type' => ['nullable', 'in:none,coin,voucher'],
            'coin_amount' => ['nullable', 'integer', 'min:0'],
            'user_voucher_id' => ['nullable', 'integer', 'exists:user_vouchers,id'],
            'customer_note' => ['nullable', 'string', 'max:'.setting('customer_note_max_chars', 500)],
            // PRD §52 v4.20: catatan bonusan official PO dari Sócio (teks bebas, dibaca admin saat CO).
            'bonus_note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_note.max' => 'Catatan pembelian maksimal '.setting('customer_note_max_chars', 500).' karakter.',
        ];
    }

    /**
     * Koin dan voucher tidak boleh dipakai bersamaan (PRD 20.6: "pilih salah satu").
     */
    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $type = $this->input('discount_type');

            if ($this->filled('user_voucher_id') && $type !== Order::DISCOUNT_VOUCHER) {
                $validator->errors()->add('user_voucher_id', 'Koin dan voucher tidak bisa digunakan bersamaan.');
            }

            if ($this->filled('coin_amount') && $type !== Order::DISCOUNT_COIN) {
                $validator->errors()->add('coin_amount', 'Koin dan voucher tidak bisa digunakan bersamaan.');
            }

            if ($type === Order::DISCOUNT_COIN && ! $this->filled('coin_amount')) {
                $validator->errors()->add('coin_amount', 'Jumlah koin wajib diisi.');
            }

            if ($type === Order::DISCOUNT_VOUCHER && ! $this->filled('user_voucher_id')) {
                $validator->errors()->add('user_voucher_id', 'Pilih voucher yang akan dipakai.');
            }

            // Kurir wajib bayar penuh: ongkir & premi asuransi adalah biaya nyata
            // yang harus dilunasi di muka, bukan bagian barang yang boleh dicicil.
            // Ditawarkan juga ke frontend (opsi DP disembunyikan), tapi aturan
            // sesungguhnya dijaga di sini — request langsung tetap ditolak.
            if ($this->input('platform') === Order::PLATFORM_MANUAL && $this->input('scheme') === 'dp') {
                $validator->errors()->add('scheme', 'Pembayaran DP tidak tersedia untuk pengiriman kurir — ongkir dan asuransi harus dilunasi di muka. Pilih Bayar Penuh.');
            }

            // payment_method wajib saat submit order (bukan saat summary).
            if ($this->routeIs('checkout.store') && ! $this->filled('payment_method')) {
                $validator->errors()->add('payment_method', 'Pilih metode pembayaran.');
            }

            // PRD §52 v4.21: koin & voucher MATI untuk semua status Sócio (bukan
            // hanya aktif); skema wajib fp.
            $customer = Customer::firstWhere('user_id', $this->user()?->id);
            if ($customer?->isSocio()) {
                if ($this->filled('discount_type') && $type !== null) {
                    $validator->errors()->add('discount_type', 'Koin dan voucher tidak dapat dipakai pada order reseller.');
                }
                if ($this->input('scheme') === 'dp') {
                    $validator->errors()->add('scheme', 'Mercatoria tidak menerima DP untuk order reseller — pilih pembayaran penuh di muka.');
                }
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function checkoutData(): array
    {
        return [
            'platform' => $this->input('platform'),
            'courier' => $this->input('platform') === Order::PLATFORM_MANUAL
                ? ($this->input('courier') ?: Order::COURIER_JNE)
                : null,
            'shipping_service' => $this->input('platform') === Order::PLATFORM_MANUAL
                ? $this->input('shipping_service')
                : null,
            'scheme' => $this->input('scheme'),
            'payment_method' => $this->input('payment_method'),
            'discount_type' => $this->input('discount_type'),
            'coin_amount' => $this->input('coin_amount') !== null ? (int) $this->input('coin_amount') : null,
            'user_voucher_id' => $this->input('user_voucher_id') !== null ? (int) $this->input('user_voucher_id') : null,
            'customer_note' => $this->input('customer_note'),
            'bonus_note' => $this->input('bonus_note'),
        ];
    }
}
