<?php

namespace App\Http\Requests\Frontend;

use App\Models\PaymentMethod;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
            'platform' => ['required', 'in:toco,shopee'],
            'scheme' => ['required', 'in:fp,dp'],
            'payment_method' => ['required', 'in:bca,qris,shopeepay', function (string $attribute, mixed $value, Closure $fail): void {
                if (PaymentMethod::where('code', $value)->where('is_active', false)->exists()) {
                    $fail('Metode pembayaran tidak tersedia.');
                }
            }],
        ];
    }

    /**
     * @return array{platform: string, scheme: string, payment_method: string}
     */
    public function paymentOptions(): array
    {
        return [
            'platform' => (string) $this->input('platform'),
            'scheme' => (string) $this->input('scheme'),
            'payment_method' => (string) $this->input('payment_method'),
        ];
    }
}
