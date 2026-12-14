<?php

namespace App\Http\Requests\Admin;

use App\Models\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;

class OrderStatusFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Keputusan desain: field "Catatan perubahan" dihapus — admin ganti status
        // tanpa mengetik alasan. Penjelasan di timeline tetap ditulis sistem
        // (mis. "Bukti bayar diverifikasi", "Lewat 1x24 jam tanpa bukti bayar valid").
        return [
            'status' => ['required', 'string', 'in:'.implode(',', array_map(
                fn (OrderStatus $status): string => $status->value,
                OrderStatus::cases()
            ))],
        ];
    }
}
