<?php

namespace App\Http\Requests\Frontend;

use App\Models\Order;
use App\Models\PaymentMethod;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * PRD 16.1: fee QRIS/marketplace bisa diganti SEBELUM maupun SESUDAH
 * "Buat Pesanan". Request ini memvalidasi perubahan platform/skema/metode
 * bayar pada order yang masih menunggu pembayaran.
 */
class UpdatePaymentOptionsRequest extends FormRequest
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
            'platform' => ['required', 'in:toco,shopee,manual'],
            'courier' => ['nullable', 'required_if:platform,manual', 'in:jne'],
            'scheme' => ['required', 'in:fp,dp'],
            'payment_method' => ['required', 'in:bca,qris,shopeepay', function (string $attribute, mixed $value, Closure $fail): void {
                if (PaymentMethod::where('code', $value)->where('is_active', false)->exists()) {
                    $fail('Metode pembayaran tidak tersedia.');
                }
            }],
        ];
    }

    /**
     * Jalur pengiriman dibekukan saat order dibuat: order kurir tetap kurir,
     * order marketplace tetap marketplace. Yang boleh diganti hanya skema
     * dan metode bayar, supaya berat/ongkir yang sudah dibekukan tidak
     * dihitung ulang dengan jalur yang berbeda.
     */
    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $order = $this->route('order');
            if (! $order instanceof Order) {
                return;
            }

            $diminta = (string) $this->input('platform');
            $manual = $order->platform === Order::PLATFORM_MANUAL;

            if ($manual && $diminta !== Order::PLATFORM_MANUAL) {
                $validator->errors()->add('platform', 'Pengiriman order ini sudah dikunci ke kurir dan tidak bisa dipindah ke marketplace.');
            }

            if (! $manual && $diminta === Order::PLATFORM_MANUAL) {
                $validator->errors()->add('platform', 'Metode pengiriman tidak bisa diganti menjadi kurir setelah pesanan dibuat.');
            }
        });
    }

    /**
     * @return array{platform: string, courier: ?string, scheme: string, payment_method: string}
     */
    public function paymentOptions(): array
    {
        return [
            'platform' => (string) $this->input('platform'),
            'courier' => $this->input('platform') === Order::PLATFORM_MANUAL
                ? (string) ($this->input('courier') ?: Order::COURIER_JNE)
                : null,
            'scheme' => (string) $this->input('scheme'),
            'payment_method' => (string) $this->input('payment_method'),
        ];
    }
}
