<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PreorderPageFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Halaman pre-order = satu halaman tunggal; title & slug dipaksa di controller.
        return true;
    }

    public function rules(): array
    {
        return [
            'content' => ['nullable', 'string'],
            // Meta deskripsi (SEO) diisi sistem — tidak lagi dari form.
            'status' => ['required', Rule::in(['draft', 'publish'])],
        ];
    }
}
