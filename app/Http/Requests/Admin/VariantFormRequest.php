<?php

namespace App\Http\Requests\Admin;

use App\Models\ProductVariant;
use App\Services\Image\UploadError;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class VariantFormRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Ala WooCommerce: SKU varian harus beda hanya di dalam produk yang
        // sama — varian produk lain boleh ber-SKU sama.
        $sku = Rule::unique('product_variants', 'sku')
            ->where('product_id', $this->route('product')?->id);

        if ($this->route('variant') instanceof ProductVariant) {
            $sku->ignore($this->route('variant'));
        }

        return [
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['nullable', 'string', 'max:100', $sku],
            'price_rmb' => ['required', 'numeric', 'gt:0'],
            // Nominal diskon varian dalam RMB; tanggalnya mengikuti produk induk.
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            // Berat tidak fallback ke berat induk (variable): kosong = 0 gram = ongkir 0.
            'weight_gram' => ['required', 'integer', 'min:1'],
            'availability' => ['required', 'in:tersedia,kosong'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:6144'], // D6: 6 MB, PRD 13.6 bilang 1 MB.
        ];
    }

    /**
     * SEBUAH VARIAN HARUS PUNYA IDENTITAS.
     *
     * "Varian" tanpa SKU dan tanpa nilai atribut tidak bisa dibedakan dari
     * varian lain mana pun: namanya (kalau diisi) hanya teks bebas, dan saat
     * diekspor ke CSV semua kolom identitasnya kosong sehingga barisnya tidak
     * bisa dipasangkan kembali ke induknya saat diimpor. Karena itu pemilik
     * wajib mengisi minimal salah satu: SKU, atau nilai atribut.
     *
     * Form tambah variasi manual tidak punya isian atribut (atribut dipasang
     * lewat "Buat Variasi Otomatis"), jadi di jalur itu SKU-nya yang wajib.
     * Jalur tabel varian tetap bisa mengosongkan SKU karena varian yang lahir
     * dari kombinasi atribut sudah membawa nilai atributnya.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('sku')) {
                    return;
                }

                if (trim((string) $this->input('sku')) !== '') {
                    return;
                }

                // Varian lama (mode ubah) boleh tetap tanpa SKU selama punya
                // nilai atribut — identitasnya sudah jelas dari matriks.
                $variant = $this->route('variant');
                if ($variant instanceof ProductVariant && $variant->attributeValues()->exists()) {
                    return;
                }

                $validator->errors()->add(
                    'sku',
                    'Isi SKU varian ini, atau buat variannya lewat "Buat Variasi Otomatis" supaya punya nilai atribut '
                    .'(mis. Karakter: Phainon, Ukuran: M). Tanpa keduanya, varian tidak bisa dibedakan dari varian lain '
                    .'dan akan hilang saat katalog diekspor lalu diimpor lagi.'
                );
            },
        ];
    }

    /**
     * Gagal level PHP (isValid() = false) selalu di-report Laravel generik
     * "The image failed to upload." — ganti dengan alasan spesifik.
     */
    public function messages(): array
    {
        $file = $this->file('image');

        if ($file instanceof UploadedFile && ! $file->isValid()) {
            return ['image.uploaded' => 'Upload gagal: '.UploadError::describe($file)];
        }

        return [];
    }
}
