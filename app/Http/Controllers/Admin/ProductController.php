<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkPriceRequest;
use App\Http\Requests\Admin\BulkProductRequest;
use App\Http\Requests\Admin\BulkWeightRequest;
use App\Http\Requests\Admin\ProductFormRequest;
use App\Http\Requests\Admin\VariantFormRequest;
use App\Models\AdminLog;
use App\Models\Developer;
use App\Models\Game;
use App\Models\MerchCategory;
use App\Models\OrderItem;
use App\Models\OrderItemSnapshot;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\Tag;
use App\Services\Image\ImageOptimizerService;
use App\Services\Image\ImageWatermarkService;
use App\Services\Image\UploadError;
use App\Services\Order\ShippingCalculatorService;
use App\Services\Seo\Ga4EventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    /** Nama sementara untuk draft yang belum diberi nama (sama dengan yang disembunyikan di form). */
    private const DRAFT_NAME = 'Draf tanpa judul';

    public function __construct(
        private ImageWatermarkService $watermark,
        private ImageOptimizerService $optimizer,
        private ShippingCalculatorService $shipping,
    ) {}

    // ──────────────────────────────────────
    // INDEX / CREATE / EDIT
    // ──────────────────────────────────────

    public function index(): View
    {
        $query = Product::with(['game', 'developer', 'store', 'tags', 'variants'])
            // PRD 13.5: konfirmasi hapus menyertakan jumlah order yang memakai produk.
            ->withCount('orderItems');

        if (request()->filled('game_id')) {
            $query->where('game_id', request('game_id'));
        }
        if (request()->filled('developer_id')) {
            $query->where('developer_id', request('developer_id'));
        }
        if (request()->filled('status') && in_array(request('status'), [Product::STATUS_PUBLISHED, Product::STATUS_DRAFT, Product::STATUS_HIDDEN], true)) {
            $query->where('status', request('status'));
        }
        if (request()->filled('type') && in_array(request('type'), [Product::TYPE_SINGLE, Product::TYPE_VARIABLE], true)) {
            $query->where('type', request('type'));
        }
        if (request()->filled('tag') && is_numeric(request('tag'))) {
            $query->whereHas('tags', fn ($t) => $t->where('tags.id', (int) request('tag')));
        }
        // Stok: produk variable dihitung tersedia bila masih punya varian tersedia.
        if (request('availability') === Product::AVAIL_TERSEDIA) {
            $query->where(fn ($w) => $w
                ->where(fn ($s) => $s->where('type', Product::TYPE_SINGLE)->where('availability', Product::AVAIL_TERSEDIA))
                ->orWhere(fn ($v) => $v->where('type', Product::TYPE_VARIABLE)
                    ->whereHas('variants', fn ($q) => $q->where('availability', Product::AVAIL_TERSEDIA))));
        } elseif (request('availability') === Product::AVAIL_KOSONG) {
            $query->where(fn ($w) => $w
                ->where(fn ($s) => $s->where('type', Product::TYPE_SINGLE)->where('availability', Product::AVAIL_KOSONG))
                ->orWhere(fn ($v) => $v->where('type', Product::TYPE_VARIABLE)
                    ->whereDoesntHave('variants', fn ($q) => $q->where('availability', Product::AVAIL_TERSEDIA))));
        }
        if (request()->filled('q')) {
            $q = request('q');
            $query->where(fn ($s) => $s->where('name', 'like', "%{$q}%")->orWhere('sku', 'like', "%{$q}%"));
        }

        match (request('sort')) {
            'terlama' => $query->orderBy('id'),
            'nama_asc' => $query->orderBy('name'),
            'nama_desc' => $query->orderByDesc('name'),
            'harga_asc' => $query->orderBy('price_rmb'),
            'harga_desc' => $query->orderByDesc('price_rmb'),
            default => $query->orderByDesc('id'),
        };

        $products = $query->paginate(30)->withQueryString();

        // Jumlah produk per status untuk tab di halaman list.
        $statusCounts = [
            'semua' => Product::count(),
            Product::STATUS_PUBLISHED => Product::where('status', Product::STATUS_PUBLISHED)->count(),
            Product::STATUS_DRAFT => Product::where('status', Product::STATUS_DRAFT)->count(),
            Product::STATUS_HIDDEN => Product::where('status', Product::STATUS_HIDDEN)->count(),
        ];

        // Rentang harga final Rp per produk (variabel: min/max antar varian).
        $priceRanges = $products->getCollection()->mapWithKeys(function (Product $product): array {
            $prices = ($product->isVariable() ? $product->variants : collect())
                ->map(fn ($variant): float => (float) $this->shipping->calculateItemShipping($product, $variant)['final_price_bersih'])
                ->filter(fn (float $price): bool => $price > 0);

            if ($prices->isEmpty()) {
                $single = (float) $this->shipping->calculateItemShipping($product)['final_price_bersih'];
                $prices = collect($single > 0 ? [$single] : []);
            }

            return [$product->id => ['min' => $prices->min(), 'max' => $prices->max()]];
        });

        return view('admin.products.index', [
            'products' => $products,
            'priceRanges' => $priceRanges,
            'statusCounts' => $statusCounts,
            'games' => Game::orderBy('name')->get(),
            'developers' => Developer::orderBy('name')->get(),
            'tags' => Tag::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product,
            'games' => Game::orderBy('name')->get(),
            'stores' => Store::orderBy('name')->get(),
            'categories' => MerchCategory::navList(),
            'tags' => Tag::navList(),
            'developers' => Developer::orderBy('name')->get(),
        ]);
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product->load('variants.attributeValues.attribute', 'tags', 'developer', 'attributes.values'),
            'games' => Game::orderBy('name')->get(),
            'stores' => Store::orderBy('name')->get(),
            'categories' => MerchCategory::navList(),
            'tags' => Tag::navList(),
            'developers' => Developer::orderBy('name')->get(),
        ]);
    }

    // ──────────────────────────────────────
    // STORE / UPDATE / DESTROY
    // ──────────────────────────────────────

    public function store(ProductFormRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        unset($data['variants'], $data['tags'], $data['attributes']);
        $data['status'] = $this->resolveStatus($request);
        $publishBlock = null;

        // Terbitkan tapi belum layak (stok/harga/berat) -> simpan sebagai draft + pesan kuning.
        if ($data['status'] === Product::STATUS_PUBLISHED
            && ($reason = $request->publishBlockedReason()) !== null) {
            $data['status'] = Product::STATUS_DRAFT;
            $publishBlock = 'Produk disimpan sebagai Draf karena '.$reason.'.';
        }

        unset($data['is_active']);

        // Produk variable: harga, berat, & diskon nominal ada di varian; induk hanya menyimpan SKU.
        // Tanggal diskon tetap di induk dan diwarisi semua varian.
        if (($data['type'] ?? null) === Product::TYPE_VARIABLE) {
            // 0 = belum diisi; harga sebenarnya ada di tiap varian.
            $data['price_rmb'] = 0;
            $data['weight_gram'] = null;
            $data['discount_amount'] = null;
            // Stok variable ditentukan varian; kolom induk tidak boleh menyimpan "kosong".
            $data['availability'] = Product::AVAIL_TERSEDIA;
        }

        if (blank($data['name'] ?? null)) {
            $data['name'] = self::DRAFT_NAME;
        }

        // Slug otomatis dari nama (atau diketik manual); selalu dibuat unik.
        $data['slug'] = (blank($data['slug'] ?? null) || $request->boolean('slug_auto'))
            ? $this->uniqueSlug(($data['slug'] ?? null) ?: $data['name'])
            : $data['slug'];
        $data = $this->processUploads($request, $data, null);

        // Satu transaksi: produk + kategori otomatis + tag + atribut/nilai + varian + split box.
        // Tanpa ini, kegagalan di tengah (mis. guard orphan) meninggalkan atribut setengah jadi.
        [$product, $blocked] = DB::transaction(function () use ($request, $data): array {
            $product = Product::create($data + ['sold_count' => 0]);

            if (! $product->merch_category_id) {
                $product->update([
                    'merch_category_id' => MerchCategory::matchFor($product->name, $product->slug)?->id,
                ]);
            }

            if ($request->filled('tags')) {
                $product->tags()->sync($request->input('tags'));
            }

            $this->syncAttributes($request, $product);
            $this->syncVariants($request, $product);
            // Umpan pemilik 14 Des: produk variable baru dengan atribut tapi TANPA
            // baris varian -> buat varian langsung (konsisten dengan Simpan Atribut
            // di mode edit), biar tab Varian tak pernah kosong tanpa langkah ekstra.
            if (($data['type'] ?? null) === Product::TYPE_VARIABLE
                && ! $product->variants()->exists()
                && $product->attributes()->whereHas('values')->exists()) {
                $this->reconcileVariants($product);
            }
            $this->syncSplitBox($product);

            return [$product, $this->enforcePublishRules($product)];
        });

        AdminLog::record($request->user(), 'create', 'Product', $product->id, null, $product->only(array_keys($data)), 'Tambah produk');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'product_id' => $product->id,
                // Jangan sampai pesan "kenapa jadi draf" tertelan di jalur AJAX.
                'warning' => $publishBlock,
            ]);
        }

        $redirect = redirect()->route('office.products.edit', $product)
            ->with('status', 'Produk berhasil dibuat.')
            ->with('just_created', true);

        if ($publishBlock) {
            $redirect->with('warning', $publishBlock);
        }

        return $blocked ? $redirect->with('warning', $blocked) : $redirect;
    }

    public function update(ProductFormRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();
        unset($data['variants'], $data['tags'], $data['attributes']);
        $data['status'] = $this->resolveStatus($request);
        $publishBlock = null;

        // Terbitkan tapi belum layak (stok/harga/berat) -> simpan sebagai draft + pesan kuning.
        if ($data['status'] === Product::STATUS_PUBLISHED
            && ($reason = $request->publishBlockedReason()) !== null) {
            $data['status'] = Product::STATUS_DRAFT;
            $publishBlock = 'Produk disimpan sebagai Draf karena '.$reason.'.';
        }

        unset($data['is_active']);

        // Draft boleh tanpa nama → pertahankan nama lama (bisa nama sementara).
        if (blank($data['name'] ?? null)) {
            unset($data['name']);
        }

        // Slug otomatis mengikuti nama baru; selalu dibuat unik.
        if (blank($data['slug'] ?? null) || $request->boolean('slug_auto')) {
            $data['slug'] = $this->uniqueSlug(($data['slug'] ?? null) ?: ($data['name'] ?? $product->name), $product);
        }

        // Produk variable: harga, berat, & diskon nominal ada di varian → induk tidak menyimpan General.
        // Tanggal diskon tetap di induk dan diwarisi semua varian.
        if (($data['type'] ?? $product->type) === Product::TYPE_VARIABLE) {
            $data['price_rmb'] = 0;
            $data['weight_gram'] = null;
            $data['discount_amount'] = null;
            // Stok variable ditentukan varian; kolom induk tidak boleh menyimpan "kosong".
            $data['availability'] = Product::AVAIL_TERSEDIA;
        } else {
            // Single: field tidak dikirim → pertahankan nilai lama (jangan ditimpa kosong).
            foreach (['price_rmb', 'weight_gram'] as $key) {
                if (array_key_exists($key, $data) && blank($data[$key]) && filled($product->{$key})) {
                    unset($data[$key]);
                }
            }
        }

        if ($error = $this->splitBoxProductUniformError($product, $data)) {
            return back()->withErrors(['price_rmb' => $error])->withInput();
        }

        $data = $this->processUploads($request, $data, $product);
        [$old, $new] = AdminLog::diff($product, array_keys($data), $data);

        DB::transaction(function () use ($product, $data, $request): void {
            // Snapshot isian tabel varian SEBELUM rekonsiliasi menghapus baris yang
            // kombinasi nilainya berubah. Tanpa ini, mengganti seluruh nilai atribut
            // lewat "Simpan Perubahan" membuang harga/berat/SKU yang sudah diisi.
            $isianVarian = [];
            foreach ((array) $request->input('variants', []) as $id => $row) {
                if (is_array($row)) {
                    $isianVarian[(int) $id] = $row;
                }
            }
            $petaVarian = $this->variantComboPeta(array_keys($isianVarian));

            $product->update($data);
            $product->tags()->sync($request->input('tags', []));
            $this->syncAttributes($request, $product);
            $this->syncVariants($request, $product);
            if ($request->boolean('attributes_present')) {
                $this->variantSummary = $this->reconcileVariants($product);
                $this->isiVarianBaru($product, $isianVarian, $petaVarian);
            }
        });

        $this->fillSummaryPrice($product);
        $this->syncSplitBox($product);
        $blocked = $this->enforcePublishRules($product);

        if (! $product->merch_category_id) {
            $product->update([
                'merch_category_id' => MerchCategory::matchFor($product->name, $product->slug)?->id,
            ]);
        }

        AdminLog::record($request->user(), 'update', 'Product', $product->id, $old, $new, 'Ubah produk');

        $redirect = redirect()->route('office.products.edit', $product)->with('status', 'Produk diperbarui.');

        if ($publishBlock) {
            $redirect->with('warning', $publishBlock);
        }

        return $blocked ? $redirect->with('warning', $blocked) : $redirect;
    }

    /**
     * Simpan atribut saja (AJAX tombol "Simpan Atribut" di form produk) — tanpa
     * menyentuh field lain, tanpa reload. Diikuti swap daftar atribut di sisi JS.
     */
    public function saveAttributes(Request $request, Product $product): JsonResponse
    {
        $request->validate([
            'attributes' => ['present', 'array'],
            'attributes.*.id' => ['nullable', 'integer'],
            'attributes.*.name' => ['nullable', 'string', 'max:150'],
            'attributes.*.values' => ['nullable', 'array'],
            'attributes.*.values.*.id' => ['nullable', 'integer'],
            'attributes.*.values.*.value' => ['nullable', 'string', 'max:255'],
            'attributes.*.values.*.modifier' => ['nullable', 'integer', 'between:0,99'],
        ]);

        // Umpan pemilik 14 Des (laporan kedua): keputusan varian ikut MAKSUD DI FORM,
        // bukan tipe basi di DB — produk Single yang diganti "Produk Variable" di
        // dropdown (belum Simpan global) tetap menerima tabel varian di respons.
        // Dulu: cek hanya lihat tipe di DB → tab Varian kosong sampai Simpan global.
        $wantVariants = $product->type === Product::TYPE_VARIABLE
            || $request->input('type') === Product::TYPE_VARIABLE;

        try {
            DB::transaction(function () use ($request, $product, $wantVariants): void {
                $this->syncAttributes($request, $product);
                // Keputusan desain (UX): simpan atribut = varian IKUT disesuaikan —
                // dulu butuh tombol "Generate" terpisah baru muncul varian.
                if ($wantVariants) {
                    $this->variantSummary = $this->reconcileVariants($product);
                }
            });
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => implode(' ', collect($e->errors())->flatten()->all()),
            ], 422);
        }

        $product->load('attributes.values');

        $variants = null;
        if ($wantVariants) {
            $product->load('variants.attributeValues');
            $variants = $this->renderVariantsPartial($product)->render();
        }

        return response()->json([
            'success' => true,
            'html' => view('admin.products.partials.attributes', [
                'product' => $product,
                'isSplitBox' => $product->is_split_box,
            ])->render(),
            'attrCount' => $product->attributes->count(),
            // Tabel varian ikut di-refresh tanpa reload (kalau produk variable).
            'variantsHtml' => $variants,
            'variant_count' => $product->variants()->count(),
            'variant_summary' => $this->variantSummary,
            // URL varian — dibutuhkan JS kalau halaman dimuat saat produk belum
            // ada / tipe belum variable (alur draft baru & ganti tipe).
            'urls' => [
                'table' => route('office.products.variants-table', $product),
                'save' => route('office.products.variants-save', $product),
                'generate' => route('office.products.generate-variations', $product),
            ],
        ]);
    }

    /** Ringkasan rekonsiliasi terakhir (dipakai pesan respons saveAttributes). */
    private ?array $variantSummary = null;

    /**
     * Rekonsiliasi varian dari atribut yang ada — dipakai tombol "Generate"
     * DAN sejak keputusan desain juga otomatis saat simpan atribut.
     *
     * @return array{created: int, kept: int, deleted: int}
     */
    private function reconcileVariants(Product $product): array
    {
        // Atribut tanpa nilai dilewati (kalau ikut dihitung, hasil kombinasi jadi kosong).
        $attributes = $product->attributes()->with('values')->get()
            ->filter(fn ($attr) => $attr->values->isNotEmpty())
            ->values();

        if ($attributes->isEmpty()) {
            // Semua atribut hilang: tidak ada kombinasi yang berlaku — varian
            // hasil atribut ikut dibersihkan, cukup varian manual yang tersisa.
            [$kept, $deleted] = DB::transaction(function () use ($product): array {
                $kept = 0;
                $deleted = 0;

                foreach ($product->variants()->with('attributeValues')->get() as $variant) {
                    if ($variant->is_manual) {
                        $kept++;

                        continue;
                    }

                    // Penjaga kloter (Split Box) — lihat prepareSplitBoxReplace().
                    // Hapus lewat query builder: model delete() akan menghapus
                    // baris pengganti ber-id sama yang dibuat penjaga itu.
                    $this->prepareSplitBoxReplace($variant);
                    $this->deleteVariantWithFiles($variant);
                    ProductVariant::query()->whereKey($variant->id)->delete();
                    $deleted++;
                }

                return [$kept, $deleted];
            });

            return ['created' => 0, 'kept' => $kept, 'deleted' => $deleted];
        }

        $total = $attributes->reduce(fn ($carry, $attr) => $carry * $attr->values->count(), 1);
        if ($total > 500) {
            // Terlalu banyak kombinasi: jangan sentuh varian sama sekali —
            // kembalikan ringkasan netral.
            return ['created' => 0, 'kept' => $product->variants()->count(), 'deleted' => 0];
        }

        // Kombinasi yang seharusnya ada, di-key oleh daftar id nilai yang terurut.
        $expected = [];
        foreach ($this->generateCombinations($attributes) as $combo) {
            $valueIds = collect($combo)->pluck('id')->sort()->values()->all();
            $expected[implode('-', $valueIds)] = [
                'value_ids' => $valueIds,
                'name' => collect($combo)->pluck('value')->join(' / '),
            ];
        }

        // Rekonsiliasi: pertahankan yang cocok, buat yang belum ada, hapus yang sudah basi.
        [$created, $kept, $deleted] = DB::transaction(function () use ($product, $expected): array {
            $created = 0;
            $kept = 0;
            $deleted = 0;
            $seen = [];

            foreach ($product->variants()->with('attributeValues')->get() as $variant) {
                // Varian manual (Tambah Manual — bebas tanpa nilai atribut) dilindungi:
                // rekonsiliasi hanya mengurus kombinasi atribut, bukan varian bebas.
                // Penanda is_manual, BUKAN heuristik "tanpa baris atribut" — dulu
                // nilai atribut yang diganti menghapus pivot (cascade) sehingga
                // varian hasil atribut keliru dianggap manual dan nyangkut.
                if ($variant->is_manual) {
                    $kept++;

                    continue;
                }

                $valueIds = $variant->attributeValues->pluck('id')->sort()->values()->all();
                $key = implode('-', $valueIds);

                // Cocok: SKU/harga/berat/gambar dipertahankan, tapi nama varian
                // tetap disinkronkan dengan nilai atribut terkini — nilai yang
                // di-rename tidak boleh meninggalkan nama varian lama.
                if (isset($expected[$key]) && ! isset($seen[$key])) {
                    $seen[$key] = true;
                    if ($variant->name !== $expected[$key]['name']) {
                        $variant->update(['name' => $expected[$key]['name']]);
                    }
                    $kept++;

                    continue;
                }

                // Hapus lewat query builder supaya baris pengganti penjaga kloter
                // (lihat prepareSplitBoxReplace) tidak ikut terhapus.
                $this->prepareSplitBoxReplace($variant);
                $this->deleteVariantWithFiles($variant);
                ProductVariant::query()->whereKey($variant->id)->delete();
                $deleted++;
            }

            foreach ($expected as $key => $row) {
                if (isset($seen[$key])) {
                    continue;
                }

                $variant = $product->variants()->create([
                    'name' => $row['name'],
                    'sku' => null,
                    'price_rmb' => null,
                    'weight_gram' => null,
                    'availability' => Product::AVAIL_TERSEDIA,
                ]);

                $variant->attributeValues()->sync($row['value_ids']);
                $created++;
            }

            return [$created, $kept, $deleted];
        });

        return ['created' => $created, 'kept' => $kept, 'deleted' => $deleted];
    }
    // ──────────────────────────────────────
    // VARIANT TABLE (AJAX ala WooCommerce)
    // ──────────────────────────────────────

    /** Jumlah varian per halaman di tabel Varian (ala WooCommerce). */
    public const VARIANTS_PER_PAGE = 15;

    /**
     * Partial tabel varian dengan pagination. Logika pagination hidup di partial
     * (sumber tunggal): render awal form, AJAX navigasi, dan hasil Simpan Varians
     * memakai cara yang sama — jadi tampilannya konsisten.
     */
    private function renderVariantsPartial(Product $product): View
    {
        return view('admin.products.partials.variants', ['product' => $product]);
    }

    /**
     * GET: partial tabel varian (pagination ala WooCommerce). Response HTML
     * langsung ditukar ke #variants-list oleh JS di form produk.
     */
    public function variantsTable(Product $product): View
    {
        return $this->renderVariantsPartial($product);
    }

    /**
     * POST: tombol "Simpan Varians" — simpan baris tabel varian secara terpisah
     * dari tombol Simpan produk utama (request keputusan pemilik, ala WooCommerce).
     * Validasi gagal -> 422 + daftar pesan; sukses -> JSON dengan HTML partial baru.
     */
    public function saveVariants(Request $request, Product $product): JsonResponse
    {
        try {
            DB::transaction(function () use ($request, $product): void {
                $this->syncVariants($request, $product);

                if ($error = $this->splitBoxProductUniformError($product->refresh(), [])) {
                    throw ValidationException::withMessages(['price_rmb' => $error]);
                }
            });
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => implode(' ', collect($e->errors())->flatten()->all()),
                'errors' => $e->errors(),
            ], 422);
        }

        // Keputusan desain: Simpan Varians HANYA menyentuh varian — status terbit
        // produk global tidak ikut diubah di sini (aturan terbit tetap jalan saat Simpan global).

        AdminLog::record($request->user(), 'update', 'Product', $product->id, null, null, 'Simpan varian (tabel)');

        return response()->json([
            'success' => true,
            'html' => $this->renderVariantsPartial($product)->render(),
            'variantCount' => $product->variants()->count(),
            'message' => 'Varians tersimpan.',
        ]);
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $this->deleteProductWithFiles($product, $request->user(), 'Hapus permanen');

        return redirect()->route('office.products.index')->with('status', 'Produk dihapus permanen.');
    }

    // ──────────────────────────────────────
    // GENERATE VARIATIONS
    // ──────────────────────────────────────

    public function generateVariations(Request $request, Product $product): JsonResponse
    {
        if ($product->type !== Product::TYPE_VARIABLE) {
            return response()->json(['success' => false, 'message' => 'Produk bukan variable'], 422);
        }

        // Atribut tanpa nilai dilewati (kalau ikut dihitung, hasil kombinasi jadi kosong).
        $attributes = $product->attributes()->with('values')->get()
            ->filter(fn ($attr) => $attr->values->isNotEmpty())
            ->values();

        if ($attributes->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Belum ada atribut yang punya nilai'], 422);
        }

        $total = $attributes->reduce(fn ($carry, $attr) => $carry * $attr->values->count(), 1);
        if ($total > 500) {
            return response()->json(['success' => false, 'message' => "Terlalu banyak kombinasi ({$total}). Maksimal 500 varian sekali generate."], 422);
        }

        $summary = $this->reconcileVariants($product);
        $created = $summary['created'];
        $kept = $summary['kept'];
        $deleted = $summary['deleted'];

        AdminLog::record($request->user(), 'create', 'Product', $product->id, null, [
            'created' => $created,
            'kept' => $kept,
            'deleted' => $deleted,
        ], "Rekonsiliasi varian: {$created} baru, {$kept} dipertahankan, {$deleted} dihapus");

        return response()->json([
            'success' => true,
            'message' => "{$created} varian baru, {$kept} dipertahankan, {$deleted} dihapus.",
            'created' => $created,
            'kept' => $kept,
            'deleted' => $deleted,
            // Keputusan desain: generate kini tanpa reload halaman — total varian
            // dikirim supaya JS bisa memperbarui counter partial langsung.
            'variant_count' => $product->variants()->count(),
        ]);
    }

    private function generateCombinations($attributes): array
    {
        $sets = $attributes->map(fn ($attr) => $attr->values->map(fn ($v) => [
            'id' => $v->id,
            'value' => $v->value,
        ])->all())->all();

        $result = [[]];
        foreach ($sets as $set) {
            $tmp = [];
            foreach ($result as $r) {
                foreach ($set as $item) {
                    $tmp[] = array_merge($r, [$item]);
                }
            }
            $result = $tmp;
        }

        return $result;
    }

    private function syncAttributes(Request $request, Product $product): void
    {
        $attributes = $request->input('attributes', []);
        $keepIds = [];

        foreach ($attributes as $attrData) {
            if (blank($attrData['name'] ?? null)) {
                continue;
            }

            if (! empty($attrData['id'])) {
                $attr = $product->attributes()->firstWhere('id', $attrData['id']);
                if ($attr) {
                    $attr->update(['name' => $attrData['name']]);
                }
            } else {
                $attr = $product->attributes()->create(['name' => $attrData['name']]);
            }

            if (! $attr) {
                continue;
            }

            $keepIds[] = $attr->id;
            $existingIds = [];
            foreach ($attrData['values'] ?? [] as $valData) {
                if (blank($valData['value'] ?? null)) {
                    continue;
                }

                if (! empty($valData['id'])) {
                    $val = $attr->values()->firstWhere('id', $valData['id']);
                    if ($val) {
                        $val->update([
                            'value' => $valData['value'],
                            'modifier' => $valData['modifier'] ?? 0,
                        ]);
                        $existingIds[] = $val->id;
                    }
                } else {
                    $val = $attr->values()->create([
                        'value' => $valData['value'],
                        'modifier' => $valData['modifier'] ?? 0,
                    ]);
                    $existingIds[] = $val->id;
                }
            }

            // Value yang dihapus dari form langsung dihapus — pivot ke varian
            // ikut terkirim (cascade), dan rekonsiliasi di bawah membersihkan
            // varian yang kini kehilangan kombinasi. Dulu ada palang "tidak bisa
            // menghapus nilai yang dipakai varian" yang memaksa pemilik hapus
            // varian manual satu per satu sebelum bisa mengganti nilai.
            $valuesToDelete = $attr->values()->whereNotIn('id', $existingIds)->get();
            $valuesToDelete->each->delete();
        }

        // Atribut yang dihapus di form ikut dihapus (hanya bila form memang mengirim daftar atribut).
        // Sama seperti value: palang diganti rekonsiliasi otomatis — varian non-manual
        // yang kehilangan kombinasi dibersihkan reconcileVariants di bawah.
        if ($request->boolean('attributes_present')) {
            $attributesToDelete = $product->attributes()->whereNotIn('id', $keepIds)->get();

            $attributesToDelete->each(function ($attr): void {
                $attr->values()->delete();
                $attr->delete();
            });
        }
    }

    /**
     * Simpan SKU/harga/berat/ketersediaan per varian yang dikirim tabel Varian di form produk.
     * Hanya kolom yang diisi yang diubah; Split Box tetap wajib seragam.
     */
    private function syncVariants(Request $request, Product $product): void
    {
        $rows = $request->input('variants');

        if (! is_array($rows) || $rows === []) {
            return;
        }

        Validator::make(['variants' => $rows], [
            'variants.*.sku' => ['nullable', 'string', 'max:64'],
            'variants.*.price_rmb' => ['nullable', 'numeric', 'gt:0'],
            'variants.*.weight_gram' => ['nullable', 'integer', 'min:1'],
            'variants.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'variants.*.availability' => ['nullable', Rule::in(['tersedia', 'kosong'])],
        ], [], [
            'variants.*.sku' => 'SKU varian',
            'variants.*.price_rmb' => 'harga varian',
            'variants.*.weight_gram' => 'berat varian',
            'variants.*.discount_amount' => 'diskon varian',
            'variants.*.availability' => 'ketersediaan varian',
        ])->validate();

        $variants = $product->variants()->whereIn('id', array_map('intval', array_keys($rows)))->get()->keyBy('id');

        foreach ($rows as $id => $row) {
            $variant = $variants->get((int) $id);
            if (! $variant) {
                continue;
            }

            $changes = [];

            // SKU varian: kosong = null (pemakaian jatuh ke SKU induk lewat effectiveSku()).
            if (array_key_exists('sku', $row)) {
                $sku = trim((string) ($row['sku'] ?? ''));

                if ($sku === '') {
                    $changes['sku'] = null;
                } else {
                    $taken = ProductVariant::where('sku', $sku)->whereKeyNot($variant->id)->exists();

                    if ($taken) {
                        throw ValidationException::withMessages([
                            "variants.{$id}.sku" => "SKU varian '{$sku}' sudah dipakai varian lain.",
                        ]);
                    }

                    $changes['sku'] = $sku;
                }
            }

            if (filled($row['price_rmb'] ?? null)) {
                $changes['price_rmb'] = $row['price_rmb'];
            }
            // Diskon nominal varian (RMB): kosong = null, supaya bisa dihapus dan tidak ada fallback tersembunyi.
            if (array_key_exists('discount_amount', $row)) {
                $nominal = trim((string) ($row['discount_amount'] ?? ''));
                $changes['discount_amount'] = $nominal === '' ? null : (float) $nominal;
            }
            if (filled($row['weight_gram'] ?? null)) {
                $changes['weight_gram'] = (int) $row['weight_gram'];
            }
            if (filled($row['availability'] ?? null)) {
                $changes['availability'] = $row['availability'];
            }
            if ($request->hasFile("variants.{$id}.image")) {
                $changes['image_path'] = $this->storeImage($request->file("variants.{$id}.image"), 'var', $variant->image_path, 'image');
            } elseif (filter_var($row['remove_image'] ?? null, FILTER_VALIDATE_BOOLEAN) && $variant->image_path) {
                // Tombol X di tabel variasi: hapus file, baris varian tetap ada.
                $this->deleteVariantWithFiles($variant);
                $changes['image_path'] = null;
            }

            if ($changes !== []) {
                $variant->update($changes);
            }
        }

        if ($error = $this->splitBoxProductUniformError($product->refresh(), [])) {
            throw ValidationException::withMessages(['price_rmb' => $error]);
        }
    }

    /** Slug unik: nama-produk, nama-produk-2, nama-produk-3, ... */
    private function uniqueSlug(string $source, ?Product $ignore = null): string
    {
        $base = Str::slug($source) ?: 'produk';
        $slug = $base;

        for ($n = 2; Product::where('slug', $slug)->when($ignore, fn ($q) => $q->whereKeyNot($ignore->id))->exists(); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }

    /** Produk variable tanpa harga produk: isi sekali dengan harga varian terendah (cadangan agar tidak Rp0). */
    private function fillSummaryPrice(Product $product): void
    {
        $product->refresh();

        if ($product->type !== Product::TYPE_VARIABLE || (float) $product->price_rmb > 0) {
            return;
        }

        $lowest = $product->variants()->where('price_rmb', '>', 0)->min('price_rmb');

        if ($lowest !== null) {
            $product->update(['price_rmb' => $lowest]);
        }
    }

    /**
     * Produk variable hanya boleh terbit bila punya varian dengan harga & berat.
     * Kalau belum memenuhi, produk dijadikan draft dan alasannya dikembalikan.
     */
    private function enforcePublishRules(Product $product): ?string
    {
        $product->refresh();

        if (! $product->is_active || $product->type !== Product::TYPE_VARIABLE) {
            return null;
        }

        $variants = $product->variants()->get();

        $reason = null;
        if ($variants->isEmpty()) {
            $reason = 'Produk variable belum punya varian.';
        } elseif ($variants->contains(fn ($v) => (float) ($v->price_rmb ?? 0) <= 0)) {
            $reason = 'Harga semua varian harus diisi.';
        } elseif ($variants->contains(fn ($v) => (int) ($v->weight_gram ?? 0) <= 0)) {
            // Berat varian tidak punya fallback ke berat induk: kosong = 0 gram = ongkir 0.
            $reason = 'Berat semua varian harus diisi.';
        }

        if ($reason) {
            $product->update(['is_active' => false]);

            return $reason.' Produk disimpan sebagai draft.';
        }

        return null;
    }

    // ──────────────────────────────────────
    // DUPLICATE / PREVIEW
    // ──────────────────────────────────────

    public function duplicate(Request $request, Product $product): RedirectResponse
    {
        $copy = $this->duplicateProduct($product, $request->user());

        return redirect()->route('office.products.edit', $copy)
            ->with('status', 'Produk diduplikat sebagai draft.');
    }

    public function splitClone(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'split_name' => ['required', 'string', 'max:150'],
            'split_price_rmb' => ['required', 'numeric', 'min:0'],
        ]);

        $copy = $this->duplicateProduct($product, $request->user(), withVariants: false);

        $baseName = trim(preg_replace('/\s*\(\s*split\s*box\s*\)\s*$/i', '', $data['split_name']));
        $name = ($baseName !== '' ? $baseName : $product->name).' (Split Box)';
        $baseSlug = Str::slug($baseName !== '' ? $baseName : $product->name).'-split-box';
        $slug = $baseSlug;
        for ($n = 2; Product::where('slug', $slug)->whereKeyNot($copy->id)->exists(); $n++) {
            $slug = $baseSlug.'-'.$n;
        }

        $copy->update([
            'name' => $name,
            'slug' => $slug,
            'price_rmb' => $data['split_price_rmb'],
            'is_split_box' => true,
        ]);
        $this->syncSplitBox($copy);

        return redirect()->route('office.products.edit', $copy)
            ->with('status', 'Produk split box dibuat sebagai draft.');
    }

    private function duplicateProduct(Product $product, $user, bool $withVariants = true): Product
    {
        $product->loadMissing(['variants.attributeValues', 'attributes.values', 'tags']);

        $copy = $product->replicate(['sold_count']);
        $copy->name = $product->name.' (Salinan)';
        $copy->sku = $product->sku.'-COPY-'.Str::random(4);
        $copy->slug = $product->slug.'-copy-'.Str::random(4);
        $copy->is_active = false;

        // Foto tidak disalin — produk baru butuh gambar sendiri (hemat storage).
        $copy->image_path = null;
        $copy->description_image_path = null;

        $copy->save();

        // Salin atribut + nilainya; simpan pemetaan id nilai lama → baru.
        $valueMap = [];
        foreach ($product->attributes as $attribute) {
            $newAttribute = $attribute->replicate();
            $newAttribute->product_id = $copy->id;
            $newAttribute->save();

            foreach ($attribute->values as $value) {
                $newValue = $value->replicate();
                $newValue->product_attribute_id = $newAttribute->id;
                $newValue->save();
                $valueMap[$value->id] = $newValue->id;
            }
        }

        foreach ($withVariants ? $product->variants : [] as $variant) {
            $variantCopy = $variant->replicate();
            $variantCopy->sku = $variant->sku ? $variant->sku.'-COPY-'.Str::random(4) : null;
            $variantCopy->product_id = $copy->id;
            $variantCopy->image_path = null;

            $variantCopy->save();

            // Relasi varian ↔ nilai atribut ikut disalin.
            $newValueIds = $variant->attributeValues
                ->pluck('id')
                ->map(fn ($id) => $valueMap[$id] ?? null)
                ->filter()
                ->values()
                ->all();
            $variantCopy->attributeValues()->sync($newValueIds);
        }

        $copy->tags()->sync($product->tags->pluck('id')->all());

        if ($withVariants) {
            $this->duplicateSplitBox($product, $copy);
        }

        AdminLog::record($user, 'create', 'Product', $copy->id, null, [
            'duplicate_of' => $product->id,
            'sku' => $copy->sku,
        ], 'Duplikat produk (draft)');

        return $copy;
    }

    private function syncSplitBox(Product $product): void
    {
        $product->refresh();

        if (! $product->is_split_box) {
            return;
        }

        $splitBox = $product->splitBox()->firstOrCreate([]);
        $existing = $splitBox->slots()->pluck('variant_id');
        $order = (int) $splitBox->slots()->max('sort_order');

        foreach ($product->variants()->with('attributeValues')->whereNotIn('id', $existing)->orderBy('id')->get() as $variant) {
            $splitBox->slots()->create([
                'variant_id' => $variant->id,
                // Character slot default tetap 1; qty_per_box diatur admin lewat
                // manajer Split Box (livewire), bukan diturunkan dari modifier —
                // modifier mengubah harga, bukan komposisi box.
                'qty_per_box' => 1,
                'sort_order' => ++$order,
            ]);
        }
    }

    private function duplicateSplitBox(Product $product, Product $copy): void
    {
        $source = $product->splitBox()->with('slots')->first();

        if (! $product->is_split_box || ! $source) {
            return;
        }

        $newVariants = $copy->variants()->get()->keyBy(fn ($v) => preg_replace('/-COPY-[A-Za-z0-9]{4}$/', '', $v->sku));
        $splitBox = $copy->splitBox()->create([]);

        foreach ($source->slots as $slot) {
            $variant = $newVariants->get($slot->variant?->sku);
            if ($variant) {
                $splitBox->slots()->create([
                    'variant_id' => $variant->id,
                    'qty_per_box' => $slot->qty_per_box,
                    'sort_order' => $slot->sort_order,
                ]);
            }
        }
    }

    public function preview(Product $product): View
    {
        $product->load(['variants.attributeValues.attribute', 'tags', 'merchCategory', 'game', 'developer', 'attributes.values']);

        return view('frontend.product.show', [
            'game' => $product->game,
            'product' => $product,
            'buyable' => $product->isVariable()
                ? $product->hasBuyableVariant()
                : $product->availability === Product::AVAIL_TERSEDIA,
            'variant' => null,
            'pricing' => $this->shipping->calculateItemShipping($product),
            'variantOptions' => [],
            'userState' => null,
            'kuotaViewUsed' => null,
            'kuotaViewTotal' => null,
            'related' => Product::where('is_active', true)
                ->where('game_id', $product->game_id)
                ->where('id', '!=', $product->id)
                ->inRandomOrder()
                ->limit((int) setting('related_products_count', 6))
                ->with(['game', 'tags'])
                ->get(),
            'shipping' => $this->shipping,
        ]);
    }

    // ──────────────────────────────────────
    // BULK OPERATIONS
    // ──────────────────────────────────────

    public function bulk(BulkProductRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $products = Product::whereIn('id', $data['ids'])->get();
        $activated = 0;
        $blocked = [];

        foreach ($products as $product) {
            switch ($data['action']) {
                case 'hapus':
                    $this->deleteProductWithFiles($product, $request->user(), 'Bulk hapus permanen');
                    break;
                case 'salin':
                    $this->duplicateProduct($product, $request->user());
                    break;
                case 'publikasikan':
                    // Terbitkan dulu supaya enforcePublishRules menilai produk ini, lalu
                    // aturan terbit mengembalikannya ke draft kalau harga/berat belum lengkap.
                    $product->update(['status' => Product::STATUS_PUBLISHED]);

                    if ($reason = $this->enforcePublishRules($product)) {
                        $blocked[] = $product->name.' — '.$reason;

                        break;
                    }

                    $activated++;
                    AdminLog::record($request->user(), 'update', 'Product', $product->id,
                        ['status' => 'draft'], ['status' => Product::STATUS_PUBLISHED], 'Bulk publikasikan');
                    break;
                case 'draf':
                    $product->update(['status' => Product::STATUS_DRAFT]);
                    AdminLog::record($request->user(), 'update', 'Product', $product->id,
                        ['status' => $product->status], ['status' => Product::STATUS_DRAFT], 'Bulk jadikan draft');
                    break;
                case 'ubah_tag':
                    $product->tags()->sync($data['tag_ids'] ?? []);
                    AdminLog::record($request->user(), 'update', 'Product', $product->id,
                        null, ['tags' => $data['tag_ids'] ?? []], 'Bulk ubah tag');
                    break;
                case 'sembunyikan':
                    $product->update(['status' => Product::STATUS_HIDDEN]);
                    AdminLog::record($request->user(), 'update', 'Product', $product->id,
                        ['status' => $product->status], ['status' => Product::STATUS_HIDDEN], 'Bulk sembunyikan');
                    break;
            }
        }

        $verb = match ($data['action']) {
            'hapus' => 'dihapus permanen',
            'salin' => 'disalin',
            'publikasikan' => 'dipublikasikan',
            'draf' => 'dijadikan draft',
            'sembunyikan' => 'disembunyikan',
            'ubah_tag' => 'tag-nya diperbarui',
            default => throw new \LogicException("Aksi bulk tidak dikenal: {$data['action']}"),
        };

        $affected = $data['action'] === 'publikasikan' ? $activated : count($data['ids']);

        $redirect = redirect()->route('office.products.index')
            ->with('status', "{$affected} produk {$verb}.");

        if ($blocked !== []) {
            $message = 'Tidak bisa diterbitkan: '.implode(' ', $blocked);

            return $redirect->with('error', $message)->withErrors(['publish' => $message]);
        }

        return $redirect;
    }

    public function bulkWeight(BulkWeightRequest $request, Product $product): JsonResponse|RedirectResponse
    {
        $data = $request->validated();

        if ($error = $this->splitBoxBulkError($product, $data['ids'], ['weight_gram' => $data['weight_gram']])) {
            return $this->bulkErrorResponse($request, $product, $error);
        }

        $updated = ProductVariant::whereIn('id', $data['ids'])
            ->where('product_id', $product->id)
            ->update(['weight_gram' => $data['weight_gram']]);

        AdminLog::record($request->user(), 'update', 'Product', $product->id, null, [
            'weight_gram' => $data['weight_gram'],
            'varian' => $data['ids'],
        ], "Bulk edit berat {$updated} varian");

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'updated' => $updated, 'message' => "{$updated} varian diperbarui."]);
        }

        return redirect()->route('office.products.edit', $product)->with('status', "{$updated} varian diperbarui.");
    }

    public function bulkPrice(BulkPriceRequest $request, Product $product): JsonResponse|RedirectResponse
    {
        $data = $request->validated();

        if ($error = $this->splitBoxBulkError($product, $data['ids'], ['price_rmb' => $data['price_rmb']])) {
            return $this->bulkErrorResponse($request, $product, $error);
        }

        $updated = ProductVariant::whereIn('id', $data['ids'])
            ->where('product_id', $product->id)
            ->update(['price_rmb' => $data['price_rmb']]);

        AdminLog::record($request->user(), 'update', 'Product', $product->id, null, [
            'price_rmb' => $data['price_rmb'],
            'varian' => $data['ids'],
        ], "Bulk edit harga RMB {$updated} varian");

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'updated' => $updated, 'message' => "{$updated} varian diperbarui."]);
        }

        return redirect()->route('office.products.edit', $product)->with('status', "{$updated} varian diperbarui.");
    }

    // ──────────────────────────────────────
    // VARIANT CRUD
    // ──────────────────────────────────────

    public function storeVariant(VariantFormRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $data['image_path'] = $this->storeImage($request->file('image'), 'var', null, 'image');
        }
        unset($data['image']);

        if ($error = $this->splitBoxUniformError($product, $data)) {
            return back()->withErrors(['price_rmb' => $error])->withInput();
        }

        $variant = $product->variants()->create($data + ['is_manual' => true]);
        $this->syncSplitBox($product);

        // P1 audit (§13.4): varian baru pada produk yang sudah terbit bisa 0 gram
        // → ongkir internasional Rp 0. Jalankan ulang aturan terbit setelah CRUD varian.
        $publishReason = $this->enforcePublishRules($product);

        AdminLog::record($request->user(), 'create', 'ProductVariant', $variant->id, null, $data, 'Tambah varian');

        return redirect($this->editBackUrl($product))
            ->with('status', 'Varian dibuat.'.($publishReason ? ' '.$publishReason : ''));
    }

    public function updateVariant(VariantFormRequest $request, Product $product, ProductVariant $variant): RedirectResponse
    {
        abort_unless($variant->product_id === $product->id, 404);

        $data = $request->validated();
        $old = $variant->only(['name', 'sku', 'price_rmb', 'weight_gram', 'availability']);

        if ($request->hasFile('image')) {
            $data['image_path'] = $this->storeImage($request->file('image'), 'var', $variant->image_path, 'image');
        } elseif ($request->boolean('remove_image') && $variant->image_path) {
            $this->deleteVariantWithFiles($variant);
            $data['image_path'] = null;
        }
        unset($data['image']);

        if ($error = $this->splitBoxUniformError($product, $data, $variant)) {
            return back()->withErrors(['price_rmb' => $error])->withInput();
        }

        $data['sku'] = $data['sku'] ?? $variant->sku;
        $variant->update($data);

        // P1 audit (§13.4): berat/harga varian yang dikosongkan lewat edit juga
        // harus menjalankan aturan terbit (0 gram = ongkir 0).
        $publishReason = $this->enforcePublishRules($product);

        AdminLog::record($request->user(), 'update', 'ProductVariant', $variant->id, $old, $data, 'Edit varian');

        return redirect($this->editBackUrl($product))
            ->with('status', 'Varian diperbarui.'.($publishReason ? ' '.$publishReason : ''));
    }

    public function destroyVariant(Request $request, Product $product, ProductVariant $variant): RedirectResponse|JsonResponse
    {
        abort_unless($variant->product_id === $product->id, 404);

        AdminLog::record($request->user(), 'delete', 'ProductVariant', $variant->id, $variant->only(['name', 'sku']), null, 'Hapus varian');

        $this->deleteVariantWithFiles($variant);
        $variant->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'html' => $this->renderVariantsPartial($product)->render(),
                'variantCount' => $product->variants()->count(),
                'message' => 'Varian dihapus.',
            ]);
        }

        return redirect($this->editBackUrl($product))->with('status', 'Varian dihapus.');
    }

    /** Hapus beberapa varian sekaligus — varian yang dicentang di tabel. */
    public function bulkDeleteVariants(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $variants = $product->variants()->whereIn('id', $request->input('ids'))->get();

        $deleted = 0;
        foreach ($variants as $variant) {
            AdminLog::record($request->user(), 'delete', 'ProductVariant', $variant->id, $variant->only(['name', 'sku']), null, 'Hapus varian (terpilih)');

            $this->deleteVariantWithFiles($variant);
            $variant->delete();
            $deleted++;
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'html' => $this->renderVariantsPartial($product)->render(),
                'variantCount' => $product->variants()->count(),
                'message' => $deleted.' varian dihapus.',
            ]);
        }

        return redirect($this->editBackUrl($product))->with('status', $deleted.' varian dihapus.');
    }

    /**
     * URL edit produk, plus pagination tabel varian (vpage) supaya redirect
     * setelah tambah/hapus/bulk kembali ke halaman yang sedang dibuka.
     */
    private function editBackUrl(Product $product): string
    {
        $url = route('office.products.edit', $product);

        if ($vpage = (int) request()->input('vpage', 0)) {
            $url .= '?vpage='.$vpage;
        }

        return $url;
    }

    /**
     * Hapus seluruh varian produk (atribut & nilainya TIDAK dihapus).
     * Dipakai admin untuk membersihkan kombinasi salah sebelum mengubah atribut.
     */
    public function destroyAllVariants(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $variants = $product->variants()->get();

        if ($variants->isEmpty()) {
            return redirect($this->editBackUrl($product))
                ->with('status', 'Tidak ada varian untuk dihapus.');
        }

        DB::transaction(function () use ($variants): void {
            foreach ($variants as $variant) {
                $this->deleteVariantWithFiles($variant);
                $variant->delete();
            }
        });

        AdminLog::record($request->user(), 'delete', 'ProductVariant', $product->id, [
            'variants' => $variants->pluck('name')->all(),
        ], null, "Hapus semua varian ({$variants->count()})");

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'html' => $this->renderVariantsPartial($product)->render(),
                'variantCount' => 0,
                'message' => $variants->count().' varian dihapus. Atribut & nilainya tetap ada, silakan ubah lalu generate ulang.',
            ]);
        }

        return redirect($this->editBackUrl($product))
            ->with('status', $variants->count().' varian dihapus. Atribut & nilainya tetap ada, silakan ubah lalu generate ulang.');
    }

    /**
     * Penjaga kloter saat varian Split Box dihapus/diganti.
     *
     * split_box_slots.variant_id ber-FK CASCADE dan split_box_batch_slots
     * meng-cascade dari slot — menghapus varian ikut melenyapkan baris kloter
     * yang qty_taken-nya sudah terpakai order lama. Karena itu slot yang
     * kloternya sudah berjalan DIPINDAHKAN ke baris varian pengganti ber-id sama
     * (nama dibekukan, availability 'kosong', is_manual) sehingga riwayat kloter
     * serta sort_order/qty_per_box slot tetap utuh. Di pemanggil, DELETE varian
     * memakai query builder: cascade jalan, sedangkan pengganti (tanpa pivot —
     * FK product_variant_attribute_values juga ON DELETE CASCADE) tidak kena.
     * Rekonsiliasi selalu membuat varian dengan id baru, jadi id ini tidak
     * dipakai ulang dan tidak ada tumbukan.
     */
    private function prepareSplitBoxReplace(ProductVariant $variant): void
    {
        foreach ($variant->splitBoxSlots()->get() as $slot) {
            $punyaRiwayat = $slot->batchSlots()->where('qty_taken', '>', 0)->exists();

            // Belum ada kloter terpakai: slot boleh ikut hilang lalu dibangun
            // ulang oleh syncSplitBox (qty_per_box dari form tetap dipakai).
            if (! $punyaRiwayat) {
                continue;
            }

            $pengganti = (new ProductVariant)->forceFill([
                'id' => $variant->id,
                'product_id' => $variant->product_id,
                'name' => 'Karakter dihapus: '.mb_strimwidth((string) $variant->name, 0, 100, '…'),
                'sku' => $variant->sku,
                'price_rmb' => $variant->price_rmb,
                'weight_gram' => $variant->weight_gram,
                'availability' => Product::AVAIL_KOSONG,
                'is_manual' => true,
            ]);
            $pengganti->exists = false;
            $pengganti->save();
        }
    }

    /** Hapus file gambar varian (master, hasil optimasi, dan turunannya) tanpa menyentuh baris DB. */
    private function deleteVariantWithFiles(ProductVariant $variant): void
    {
        if ($variant->image_path && str_starts_with($variant->image_path, 'products/')) {
            if (! $this->imageInUseBySnapshot($variant->image_path)) {
                @unlink(storage_path('app/private/'.$variant->image_path));
                @unlink(storage_path('app/private/originals/'.$variant->image_path));
                $this->optimizer->deleteVariants($variant->image_path);
            }
        }
    }

    // ──────────────────────────────────────
    // PRIVATE HELPERS
    // ──────────────────────────────────────

    /**
     * Tombol "Simpan & Terapkan" di tab Atribut: mengganti seluruh nilai atribut
     * DAN mengisi baris tabel varian dalam satu transaksi.
     *
     * Kenapa perlu: "Simpan Atribut" mengirim tanpa data varian, sedangkan
     * "Simpan Varians" hanya mengubah baris yang SUDAH ada. Begitu daftar nilai
     * diganti (mis. "Chibi" menjadi "Action Figure"), rekonsiliasi menghapus
     * semua varian lama lalu membuat baris baru — SKU, harga, berat, dan foto
     * yang sudah diisi ikut hilang, dan produk hanya bisa punya satu harga baru.
     */
    public function replaceAttributes(Request $request, Product $product): JsonResponse
    {
        abort_unless($product->type === Product::TYPE_VARIABLE, 422, 'Produk ini bukan variable.');

        $request->validate([
            'attributes' => ['present', 'array'],
            'attributes.*.id' => ['nullable', 'integer'],
            'attributes.*.name' => ['nullable', 'string', 'max:150'],
            'attributes.*.values' => ['nullable', 'array'],
            'attributes.*.values.*.id' => ['nullable', 'integer'],
            'attributes.*.values.*.value' => ['nullable', 'string', 'max:255'],
            'attributes.*.values.*.modifier' => ['nullable', 'integer', 'between:0,99'],
            'previous_attribute_ids' => ['nullable', 'array'],
            'previous_attribute_ids.*' => ['integer'],
            'rows' => ['nullable', 'array'],
            'rows.*.attr' => ['nullable', 'string', 'max:2000'],
            'rows.*.sku' => ['nullable', 'string', 'max:64'],
            'rows.*.price_rmb' => ['nullable', 'numeric', 'gt:0'],
            'rows.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'rows.*.weight_gram' => ['nullable', 'integer', 'min:1'],
            'rows.*.availability' => ['nullable', Rule::in([Product::AVAIL_TERSEDIA, Product::AVAIL_KOSONG])],
        ], [], [
            'rows.*.sku' => 'SKU varian',
            'rows.*.price_rmb' => 'harga varian',
            'rows.*.discount_amount' => 'diskon varian',
            'rows.*.weight_gram' => 'berat varian',
            'rows.*.availability' => 'ketersediaan varian',
        ]);

        try {
            $ringkasan = DB::transaction(function () use ($request, $product): string {
                $sebelum = $request->input('previous_attribute_ids');
                $sebelum = is_array($sebelum)
                    ? array_map('intval', $sebelum)
                    : $product->attributes()->pluck('id')->map(fn ($id) => (int) $id)->all();

                // Baris tabel yang terlihat di halaman ini, dalam urutan render.
                /** @var \Illuminate\Support\Collection<int, array{key: string, row: array<string, mixed>}> $baris */
                $baris = collect((array) $request->input('rows', []))
                    ->map(fn ($row, $key): array => ['key' => (string) $key, 'row' => (array) $row])
                    ->values();

                // Kombinasi nilai atribut SEBELUM syncAttributes: nilai atribut yang
                // di-rename tetap memakai id yang sama, jadi kuncinya masih sahih
                // setelah rekonsiliasi. Harus dibaca di sini — baris yang dihapus
                // syncAttributes tidak bisa lagi dibaca setelahnya.
                $perKunciLama = $this->variantComboPeta(
                    array_map('intval', array_keys((array) $request->input('rows', [])))
                );

                // `attr` = daftar id nilai atribut penyusun baris (JSON) — inilah
                // kunci yang tahan terhadap nama kombinasi yang berubah.
                $terikat = [];
                $urut = [];
                foreach ($baris as $item) {
                    $attr = (string) ($item['row']['attr'] ?? '');
                    if ($attr !== '') {
                        $terikat[$item['key']] = $this->comboKey(array_keys((array) json_decode($attr, true)));
                    } else {
                        $urut[] = $item['key'];
                    }
                }

                $this->syncAttributes($request, $product);
                $this->reconcileVariants($product);

                $baru = $product->variants()->with('attributeValues')->orderBy('id')->get();
                $perKunci = [];
                foreach ($baru as $variant) {
                    $perKunci[$this->comboKey($variant->attributeValues->pluck('id')->all())] = $variant;
                }

                // Pemetaan kunci baris → varian tujuan.
                $target = [];
                $sisa = [];
                $dipakai = [];
                foreach ($terikat as $key => $kunci) {
                    if (isset($perKunci[$kunci]) && ! isset($dipakai[$kunci])) {
                        $target[$key] = $perKunci[$kunci];
                        $dipakai[$kunci] = true;
                    }
                }
                foreach ($baru as $variant) {
                    $kunci = $this->comboKey($variant->attributeValues->pluck('id')->all());
                    if (! isset($dipakai[$kunci])) {
                        $sisa[] = $variant;
                    }
                }
                foreach ($urut as $pos => $key) {
                    if (isset($sisa[$pos])) {
                        $target[$key] = $sisa[$pos];
                    }
                }

                // Baris yang atributnya TIDAK dikirim (mis. tabel varian halaman 2
                // karena pagination) tetap harus ikut pindah — kombinasi nilainya
                // dicocokkan lewat previous_attribute_ids yang dikirim JS.
                $sudah = array_map(fn ($v) => $v->id, $target);
                $isianLain = [];
                foreach ($baru as $variant) {
                    if (in_array($variant->id, $sudah, true)) {
                        continue;
                    }

                    $nilai = $variant->attributeValues->pluck('id')->map(fn ($v) => (int) $v)->all();
                    if ($nilai === [] || array_diff($nilai, $sebelum) !== []) {
                        continue;
                    }

                    $isianLain[$variant->id] = [
                        'sku' => $variant->sku,
                        'price_rmb' => $variant->price_rmb,
                        'discount_amount' => $variant->discount_amount,
                        'weight_gram' => $variant->weight_gram,
                        'availability' => $variant->availability,
                    ];
                }

                // Cegah SKU dobel sebelum menyentuh DB (kolom sku UNIQUE → kalau
                // lolos, MariaDB melempar 1062 tanpa pesan yang bisa dibaca admin).
                $this->assertReplaceSkusUnik($target);

                $diisi = 0;
                foreach ($baris as $item) {
                    $variant = $target[$item['key']] ?? null;
                    if ($variant === null) {
                        continue;
                    }

                    $row = $item['row'];
                    $data = [];
                    foreach (['sku', 'price_rmb', 'weight_gram', 'availability'] as $field) {
                        if (array_key_exists($field, $row) && $row[$field] !== null && $row[$field] !== '') {
                            $data[$field] = $row[$field];
                        }
                    }
                    // Diskon nominal varian (RMB) — kosong = hapus diskon, sama
                    // seperti simpanVariants(); tanpa ini isian kolom Diskon di
                    // tabel varian tidak pernah tersimpan.
                    if (array_key_exists('discount_amount', $row)) {
                        $nominal = trim((string) ($row['discount_amount'] ?? ''));
                        $data['discount_amount'] = $nominal === '' ? null : (float) $nominal;
                    }
                    if ($data === []) {
                        continue;
                    }

                    $variant->fill($data)->save();
                    $diisi++;
                }

                // Simpan Varians mungkin sudah menyentuh produk ini lebih dulu
                // (relasi & atribut masih sama) — pindahkan isian halaman lain
                // setelahnya supaya tidak tertimpa.
                $petaLain = [];
                foreach (array_keys($isianLain) as $id) {
                    $petaLain[$id] = $perKunciLama[$id] ?? [];
                }
                $this->isiVarianBaru($product, $isianLain, $petaLain);

                // Split Box wajib seragam — kalau baris tabel varian mengisi harga/
                // berat berbeda (atau lebih dari satu harga di antara varian),
                // gagalkan SEBELUM commit, bukan diam-diam melanggar aturan.
                if ($product->is_split_box) {
                    $semua = $product->variants()->get();
                    $harga = $semua->map(fn ($v) => (float) ($v->price_rmb ?? 0))->filter(fn ($p) => $p > 0)->unique();
                    $berat = $semua->map(fn ($v) => (int) ($v->weight_gram ?? 0))->filter(fn ($w) => $w > 0)->unique();

                    if ($harga->count() > 1 || $berat->count() > 1) {
                        throw ValidationException::withMessages([
                            'rows' => 'Produk Split Box: harga & berat semua varian harus sama — seragamkan dulu di tabel varian.',
                        ]);
                    }
                }

                return "{$diisi} baris varian diisi, ".$product->variants()->count().' varian total.';
            });
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => implode(' ', collect($e->errors())->flatten()->all()),
                'errors' => $e->errors(),
            ], 422);
        }

        $product->load('attributes.values');

        return response()->json([
            'success' => true,
            'message' => 'Atribut & varian tersimpan — '.$ringkasan,
            'html' => view('admin.products.partials.attributes', [
                'product' => $product,
                'isSplitBox' => $product->is_split_box,
            ])->render(),
            'attrCount' => $product->attributes()->count(),
            'previousAttributeIds' => $product->attributes()->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            'variantsHtml' => $this->renderVariantsPartial($product->refresh())->render(),
            'variantCount' => $product->variants()->count(),
            'urls' => [
                'table' => route('office.products.variants-table', $product),
                'save' => route('office.products.variants-save', $product),
                'generate' => route('office.products.generate-variations', $product),
            ],
        ]);
    }

    /** Kunci kombinasi nilai atribut — id dinormalkan & diurutkan seperti rekonsiliasi. */
    private function comboKey(array $valueIds): string
    {
        $ids = array_map('intval', $valueIds);
        sort($ids);

        return implode('-', $ids);
    }

    /**
     * Id nilai atribut per varian dari isian tabel varian (`variants` di form
     * produk utama) — key = id varian, value = daftar id nilai atribut asal.
     *
     * Dipakai sebelum rekonsiliasi: tanpa ini, mengganti seluruh nilai atribut
     * membuat penghapusan varian lama terjadi lebih dulu sehingga isian tabel
     * varian (harga/berat/SKU) tidak punya tujuan lagi dan hilang.
     *
     * @return array<int, array<int, int>>
     */
    private function variantComboPeta(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $peta = [];
        foreach (ProductVariant::with('attributeValues')->whereIn('id', $ids)->get() as $variant) {
            $peta[$variant->id] = $variant->attributeValues->pluck('id')->map(fn ($v) => (int) $v)->all();
        }

        return $peta;
    }

    /**
     * Pindahkan isian baris tabel varian lama ke varian hasil rekonsiliasi yang
     * kombinasi nilainya SAMA. Rekonsiliasi mempertahankan varian yang cocok
     * (id tetap), jadi hanya baris yang kombinasi nilainya berubah yang perlu
     * dipindah. Kolom kosong dilewati supaya tidak menimpa apa pun, dan SKU
     * yang bentrok dikosongkan (produk induk tetap jadi cadangan lewat
     * effectiveSku()) — bukan menggagalkan seluruh penyimpanan.
     *
     * Catatan id: id baris lama di sini adalah id SEBELUM rekonsiliasi, jadi
     * peta harus dibaca lebih dulu ($this->variantComboPeta) — bukan sesudah.
     *
     * @param  array<int, array<string, mixed>>  $baris  id varian lama → kolom yang diisi
     * @param  array<int, array<int, int>>       $peta   id varian lama → id nilai atributnya
     */
    private function isiVarianBaru(Product $product, array $baris, array $peta): void
    {
        if ($baris === [] || $peta === []) {
            return;
        }

        $perKunci = [];
        foreach ($product->variants()->with('attributeValues')->get() as $variant) {
            $perKunci[$this->comboKey($variant->attributeValues->pluck('id')->all())] = $variant;
        }

        foreach ($baris as $id => $data) {
            if (! isset($peta[$id])) {
                continue;
            }

            $variant = $perKunci[$this->comboKey($peta[$id])] ?? null;
            if ($variant === null) {
                continue;
            }

            // Varian yang sama (rekonsiliasi mempertahankan id) sudah berisi data
            // ini — tidak perlu ditulis dua kali.
            if ($variant->id === $id) {
                continue;
            }

            $bersih = array_filter($data, fn ($v) => $v !== null && $v !== '');
            if ($bersih === []) {
                continue;
            }

            if (isset($bersih['sku']) && ProductVariant::where('sku', $bersih['sku'])->whereKeyNot($variant->id)->exists()) {
                unset($bersih['sku']);
            }

            $variant->fill($bersih)->save();
        }
    }

    /**
     * SKU ganda di satu request ditolak lebih awal (kolom sku UNIQUE → kalau
     * lolos, MariaDB melempar 1062 tanpa pesan yang bisa dibaca admin).
     *
     * @param  array<string, ProductVariant>  $target
     */
    private function assertReplaceSkusUnik(array $target): void
    {
        $seen = [];
        foreach ($target as $variant) {
            $sku = trim((string) ($variant->sku ?? ''));
            if ($sku === '') {
                continue;
            }
            if (isset($seen[$sku])) {
                throw ValidationException::withMessages([
                    'rows' => "SKU varian {$sku} dipakai lebih dari satu baris.",
                ]);
            }
            $seen[$sku] = true;
        }
    }

    private function splitBoxUniformError(Product $product, array $data, ?ProductVariant $ignore = null): ?string
    {
        if (! $product->is_split_box) {
            return null;
        }

        $others = $product->variants()->when($ignore, fn ($q) => $q->whereKeyNot($ignore->id))->get();

        foreach ($others as $other) {
            if ((float) $other->price_rmb !== (float) ($data['price_rmb'] ?? $other->price_rmb)
                || (int) $other->weight_gram !== (int) ($data['weight_gram'] ?? $other->weight_gram)) {
                return 'Seluruh karakter Split Box harus memakai price_rmb dan weight_gram yang sama.';
            }
        }

        return null;
    }

    private function splitBoxProductUniformError(Product $product, array $data): ?string
    {
        if (! ($data['is_split_box'] ?? $product->is_split_box)) {
            return null;
        }

        $price = $data['price_rmb'] ?? $product->price_rmb;
        $weight = $data['weight_gram'] ?? $product->weight_gram;
        $variants = $product->variants()->get();

        $prices = $variants->map(fn ($v) => (float) ($v->price_rmb ?? $price))->unique();
        $weights = $variants->map(fn ($v) => (int) ($v->weight_gram ?? $weight))->unique();

        if ($prices->count() > 1 || $weights->count() > 1) {
            return 'Seluruh karakter Split Box harus memakai price_rmb dan weight_gram yang sama.';
        }

        return null;
    }

    private function splitBoxBulkError(Product $product, array $ids, array $changes): ?string
    {
        if (! $product->is_split_box) {
            return null;
        }

        $allIds = $product->variants()->pluck('id')->all();
        if (array_diff($allIds, array_map('intval', $ids)) !== []) {
            return 'Produk Split Box: harga dan berat harus sama untuk seluruh karakter, pilih semua varian.';
        }

        return null;
    }

    private function bulkErrorResponse(Request $request, Product $product, string $error): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'message' => $error], 422);
        }

        return redirect($this->editBackUrl($product))->withErrors(['bulk' => $error]);
    }

    /**
     * Status dari form; fallback ke is_active untuk pemanggil lama.
     */
    private function resolveStatus(Request $request): string
    {
        $status = (string) $request->input('status', '');

        if (in_array($status, [Product::STATUS_PUBLISHED, Product::STATUS_DRAFT, Product::STATUS_HIDDEN], true)) {
            return $status;
        }

        return $request->boolean('is_active') ? Product::STATUS_PUBLISHED : Product::STATUS_DRAFT;
    }

    private function deleteProductWithFiles(Product $product, $user, string $logMessage): void
    {
        $snapshotCount = OrderItem::where('product_id', $product->id)->count();

        AdminLog::record($user, 'delete', 'Product', $product->id,
            $product->only(['name', 'sku']), null,
            "{$logMessage} ({$snapshotCount} order_item terdampak)");

        // PRD 38: admin event + forever_delete_used (hapus permanen bersama file).
        $ga4 = app(Ga4EventService::class);
        $ga4->track('admin_delete_product', ['sku' => $product->sku]);

        if (str_contains($logMessage, 'permanen')) {
            $ga4->track('forever_delete_used', ['sku' => $product->sku]);
        }

        $imagePaths = array_filter([$product->image_path, $product->description_image_path]);
        foreach ($product->variants as $variant) {
            if ($variant->image_path) {
                $imagePaths[] = $variant->image_path;
            }
        }

        $product->delete();

        foreach (array_filter($imagePaths) as $path) {
            if (str_starts_with($path, 'products/') && ! $this->imageInUseBySnapshot($path)) {
                @unlink(storage_path('app/private/'.$path));
                @unlink(storage_path('app/private/originals/'.$path));
                $this->optimizer->deleteVariants($path);
            }
        }
    }

    private function processUploads(Request $request, array $data, ?Product $product): array
    {
        if ($request->hasFile('image')) {
            $data['image_path'] = $this->storeImage($request->file('image'), 'img', $product?->image_path, 'image');
        } elseif ($request->boolean('remove_image') && $product?->image_path) {
            if (str_starts_with($product->image_path, 'products/') && ! $this->imageInUseBySnapshot($product->image_path)) {
                @unlink(storage_path('app/private/'.$product->image_path));
                @unlink(storage_path('app/private/originals/'.$product->image_path));
                $this->optimizer->deleteVariants($product->image_path);
            }
            $data['image_path'] = null;
        }

        if ($request->hasFile('description_image')) {
            $data['description_image_path'] = $this->storeImage(
                $request->file('description_image'), 'desc', $product?->description_image_path, 'description_image'
            );
        } elseif ($request->boolean('remove_description_image') && $product?->description_image_path) {
            if (str_starts_with($product->description_image_path, 'products/') && ! $this->imageInUseBySnapshot($product->description_image_path)) {
                @unlink(storage_path('app/private/'.$product->description_image_path));
                @unlink(storage_path('app/private/originals/'.$product->description_image_path));
                $this->optimizer->deleteVariants($product->description_image_path);
            }
            $data['description_image_path'] = null;
        }

        unset($data['image'], $data['description_image'], $data['remove_description_image'], $data['remove_image']);

        return $data;
    }

    /**
     * True kalau file gambar masih dirujuk snapshot order (product_image_path /
     * variant_image_path). Keputusan pemilik 11 Des: produk boleh di-reuse
     * (A → B), tapi foto yang dibekukan order TIDAK boleh ikut terhapus.
     */
    private function imageInUseBySnapshot(string $path): bool
    {
        return OrderItemSnapshot::query()
            ->where(fn ($q) => $q->where('product_image_path', $path)
                ->orWhere('variant_image_path', $path))
            ->exists();
    }

    private function storeImage(UploadedFile $file, string $prefix, ?string $oldPath, string $field = 'image'): string
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                $field => 'Upload gagal: '.UploadError::describe($file),
            ]);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');

        try {
            $target = $this->watermark->watermark(
                $file->getRealPath(),
                'products/'.sprintf('%s-%s.%s', $prefix, Str::random(20), $ext)
            );
        } catch (\Throwable $e) {
            report($e);

            throw ValidationException::withMessages([
                $field => 'Upload gagal: '.UploadError::describeProcessing($e),
            ]);
        }

        if ($oldPath && $oldPath !== $target && str_starts_with($oldPath, 'products/')) {
            if (! $this->imageInUseBySnapshot($oldPath)) {
                @unlink(storage_path('app/private/'.$oldPath));
                @unlink(storage_path('app/private/originals/'.$oldPath));
                $this->optimizer->deleteVariants($oldPath);
            }
        }

        try {
            $this->optimizer->generate(storage_path('app/private/'.$target));
        } catch (\Throwable $e) {
            report($e);
        }

        return $target;
    }
}
