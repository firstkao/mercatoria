<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Image\UploadError;
use App\Services\Order\ShippingCalculatorService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductFormRequest extends FormRequest
{
    /**
     * Alasan produk belum layak terbit (stok/harga/berat). Null = siap terbit.
     * Dipakai controller untuk menurunkan status ke draft, bukan menolak simpan.
     */
    public function publishBlockedReason(): ?string
    {
        if ($this->input('type') === Product::TYPE_VARIABLE) {
            $variantRows = (array) $this->input('variants', []);

            if ($variantRows === []) {
                // Sejak tabel varian punya endpoint AJAX sendiri (form-variants-save),
                // form utama TIDAK mengirim data varian. Kelayakan terbit varian dinilai
                // dari DB oleh enforcePublishRules() di controller — bukan dari request.
                return null;
            }

            // Semua varian wajib punya harga & berat (selaras enforcePublishRules).
            $kurangLengkap = collect($variantRows)->contains(
                fn ($row): bool => (float) ($row['price_rmb'] ?? 0) <= 0 || (int) ($row['weight_gram'] ?? 0) <= 0
            );

            if ($kurangLengkap) {
                return 'harga atau berat varian belum lengkap';
            }

            $adaStok = collect($variantRows)->contains(
                fn ($row): bool => ($row['availability'] ?? Product::AVAIL_TERSEDIA) === Product::AVAIL_TERSEDIA
            );

            return $adaStok ? null : 'stok semua varian kosong';
        }

        if ($this->input('availability') === Product::AVAIL_KOSONG) {
            return 'stok masih kosong';
        }

        if ((int) $this->input('weight_gram') <= 0 && (int) setting('default_weight_gram', 0) <= 0) {
            return 'berat produk belum diisi';
        }

        return null;
    }

    /**
     * True bila produk akan diterbitkan: pakai `status`, fallback `is_active` untuk pemanggil lama.
     */
    private function wantsPublished(): bool
    {
        $status = (string) $this->input('status', '');

        if ($status !== '') {
            return $status === Product::STATUS_PUBLISHED;
        }

        return $this->boolean('is_active');
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $action = $this->route()->getActionMethod();
        $product = $this->route('product');

        if (in_array($action, ['store', 'update'], true)) {
            $sku = Rule::unique('products', 'sku');
            $slug = Rule::unique('products', 'slug');

            if ($product instanceof Product) {
                $sku->ignore($product);
                $slug->ignore($product);
            }

            // Produk variable: harga & berat diisi per varian; SKU tetap wajib di level produk.
            $isVariable = $this->input('type') === Product::TYPE_VARIABLE;

            return [
                'game_id' => ['required', 'exists:games,id'],
                // Keputusan pemilik 29 Nov: developer & toko wajib (tidak lagi fallback default game).
                'developer_id' => ['required', 'exists:developers,id'],
                'store_id' => ['required', 'exists:stores,id'],
                'merch_category_id' => ['nullable', 'exists:merch_categories,id'],
                // Nama wajib hanya saat diterbitkan; draft boleh tanpa nama (seperti auto-draft WooCommerce).
                'name' => ['nullable', Rule::requiredIf(fn () => $this->wantsPublished()), 'string', 'max:150'],
                'sku' => ['required', 'string', 'max:100', $sku],
                // Slug: JS form selalu mengisi (auto dari nama); controller mengisi otomatis bila kosong
                // (auto-draft WooCommerce). Unik dicek di sini untuk slug manual.
                'slug' => $this->boolean('slug_auto') ? ['nullable', 'string', 'max:170'] : ['nullable', 'string', 'max:170', $slug],
                // Produk variable: harga dinamis per varian (0 di induk). Single: harga jual wajib > 0.
                'price_rmb' => $isVariable
                    ? ['nullable', 'numeric', 'min:0']
                    : ['required', 'numeric', 'min:1'],
                'weight_gram' => ['nullable', 'integer', 'min:1'],
                'type' => ['required', 'in:single,variable'],
                'discount_amount' => ['nullable', 'numeric', 'min:0'],
                'discount_start' => ['nullable', 'date'],
                'discount_end' => ['nullable', 'date', 'after_or_equal:discount_start'],
                // Produk variable: ketersediaan ditentukan varian (induk dipaksa "tersedia" di controller).
                'availability' => [$isVariable ? 'nullable' : 'required', 'in:tersedia,kosong'],
                'status' => ['nullable', 'in:published,draft,hidden'],
                'is_active' => ['nullable', 'boolean'],
                'is_split_box' => ['nullable', 'boolean'],
                'remove_description_image' => ['nullable', 'boolean'],
                'image_path' => ['nullable', 'string', 'max:255', 'starts_with:products/'],
                // D6 (keputusan pemilik, diaktifkan kembali 27 Nov): foto Taobao besar — 6 MB.
                'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
                // D6: gambar deskripsi panjang (infografis/foto gabungan) 10 MB. PRD 13.6 bilang 1/2 MB.
                'description_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
                'tags' => ['nullable', 'array'],
                'tags.*' => ['integer', 'exists:tags,id'],
                'variants' => ['nullable', 'array'],
                'variants.*.sku' => ['nullable', 'string', 'max:100'],
                // Harga varian: boleh kosong saat draft (hasil generate), tapi 0 tidak pernah valid.
                'variants.*.price_rmb' => ['nullable', 'numeric', 'gt:0'],
                'variants.*.weight_gram' => ['nullable', 'integer', 'min:1'],
                'variants.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
                'variants.*.availability' => ['nullable', 'in:tersedia,kosong'],
                'variants.*.image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            ];
        }

        if (in_array($action, ['storeVariant', 'updateVariant'], true)) {
            $variant = $this->route('variant');
            // Ala WooCommerce: SKU varian harus beda hanya di dalam produk yang
            // sama — varian produk lain boleh ber-SKU sama.
            $sku = Rule::unique('product_variants', 'sku')
                ->where('product_id', $this->route('product')?->id);

            if ($variant instanceof ProductVariant) {
                $sku->ignore($variant);
            }

            return [
                'name' => ['required', 'string', 'max:150'],
                'sku' => ['nullable', 'string', 'max:100', $sku],
                'price_rmb' => ['required', 'numeric', 'min:0'],
                'weight_gram' => ['nullable', 'integer', 'min:1'],
                'availability' => ['required', 'in:tersedia,kosong'],
                'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            ];
        }

        if ($action === 'bulkWeight') {
            return [
                'weight_gram' => ['required', 'integer', 'min:1'],
                'ids' => ['required', 'array', 'min:1'],
                'ids.*' => ['integer', 'exists:product_variants,id'],
            ];
        }

        if ($action === 'bulk') {
            return [
                'action' => ['required', 'in:aktifkan,nonaktifkan,hapus,salin'],
                'ids' => ['required', 'array', 'min:1'],
                'ids.*' => ['integer', 'exists:products,id'],
            ];
        }

        throw new \RuntimeException(
            "ProductFormRequest: no rules for action '{$action}'. Check controller method name."
        );
    }

    public function attributes(): array
    {
        return [
            'variants.*.sku' => 'SKU Varian',
            'variants.*.discount_amount' => 'Diskon Varian',
            'variants.*.weight_gram' => 'Berat Varian',
        ];
    }

    public function messages(): array
    {
        $messages = [];

        foreach (['image', 'description_image'] as $field) {
            $file = $this->file($field);
            if ($file instanceof UploadedFile && ! $file->isValid()) {
                $messages[$field.'.uploaded'] = 'Upload gagal: '.UploadError::describe($file);
            }
        }

        foreach (array_keys($this->file('variants') ?? []) as $i) {
            $file = $this->file("variants.{$i}.image");
            if ($file instanceof UploadedFile && ! $file->isValid()) {
                $messages["variants.{$i}.image.uploaded"] = 'Upload gagal: '.UploadError::describe($file);
            }
        }

        return $messages;
    }

    public function after(): array
    {
        if (! in_array($this->route()->getActionMethod(), ['store', 'update'], true)) {
            return [];
        }

        return [
            function (Validator $validator): void {
                // Kesiapan publish (stok/harga/berat) tidak lagi memblokir simpan.
                // Controller menurunkan status ke draft + flash warning (lihat publishBlockedReason()).
            },
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['price_rmb', 'store_id', 'discount_amount'])) {
                    return;
                }

                $discountAmount = $this->input('discount_amount');

                // Tanpa harga produk (produk variable) tidak ada pembanding untuk nominal diskon.
                if ($discountAmount === null || $this->input('price_rmb') === null) {
                    return;
                }

                $product = new Product([
                    'price_rmb' => $this->input('price_rmb'),
                    'store_id' => $this->input('store_id'),
                    'weight_gram' => $this->input('weight_gram'),
                ]);

                $basePrice = app(ShippingCalculatorService::class)
                    ->calculateItemShipping($product)['base_price_bersih'];

                // discount_amount diisi admin dalam RMB → konversi dulu sebelum dibandingkan dengan harga rupiah.
                if ((float) $discountAmount * rmb_rate() > $basePrice) {
                    $validator->errors()->add(
                        'discount_amount',
                        'Nominal diskon tidak boleh melebihi harga jual produk.'
                    );
                }
            },
            function (Validator $validator): void {
                // Diskon nominal per varian tidak boleh melebihi harga varian itu sendiri (keduanya RMB).
                foreach ((array) $this->input('variants', []) as $id => $row) {
                    $price = (float) ($row['price_rmb'] ?? 0);
                    $discount = (float) ($row['discount_amount'] ?? 0);

                    if ($discount > 0 && $discount > $price) {
                        $validator->errors()->add(
                            "variants.{$id}.discount_amount",
                            'Diskon varian tidak boleh melebihi harga varian.'
                        );
                    }
                }
            },
        ];
    }
}
