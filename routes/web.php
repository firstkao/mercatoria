<?php

use App\Http\Controllers\Admin\CartAbandonmentController;
use App\Http\Controllers\Admin\CrmController;
use App\Http\Controllers\Admin\CustomerRankController as AdminCustomerRankController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DeveloperController as AdminDeveloperController;
use App\Http\Controllers\Admin\DocumentDesignController as AdminDocumentDesignController;
use App\Http\Controllers\Admin\EmailTemplateController as AdminEmailTemplateController;
use App\Http\Controllers\Admin\GameController as AdminGameController;
use App\Http\Controllers\Admin\HeroSlideController as AdminHeroSlideController;
use App\Http\Controllers\Admin\InjectOrderController as AdminInjectOrderController;
use App\Http\Controllers\Admin\LogController as AdminLogController;
use App\Http\Controllers\Admin\MerchCategoryController as AdminMerchCategoryController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\OrderPaymentController;
use App\Http\Controllers\Admin\OrderStatusController;
use App\Http\Controllers\Admin\PageAssetController;
use App\Http\Controllers\Admin\PageController as AdminPageController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\PaymentMethodController as AdminPaymentMethodController;
use App\Http\Controllers\Admin\PreorderAssetController as AdminPreorderAssetController;
use App\Http\Controllers\Admin\PreorderPageController as AdminPreorderPageController;
use App\Http\Controllers\Admin\ProductCatalogController as AdminProductCatalogController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ProgressItemController as AdminProgressItemController;
use App\Http\Controllers\Admin\RefundController as AdminRefundController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SearchController as AdminSearchController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Admin\SpammerController as AdminSpammerController;
use App\Http\Controllers\Admin\SplitBoxBatchController as AdminSplitBoxBatchController;
use App\Http\Controllers\Admin\StoreController as AdminStoreController;
use App\Http\Controllers\Admin\TagController as AdminTagController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\VoucherController as AdminVoucherController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\ComingSoonController;
use App\Http\Controllers\Frontend\CartController;
use App\Http\Controllers\Frontend\CatalogController;
use App\Http\Controllers\Frontend\CheckInController;
use App\Http\Controllers\Frontend\CheckoutController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\OrderController;
use App\Http\Controllers\Frontend\PageController;
use App\Http\Controllers\Frontend\ProductController;
use App\Http\Controllers\Frontend\ProfileController;
use App\Http\Controllers\Frontend\PublicSlugController;
use App\Http\Controllers\Frontend\ResellerController;
use App\Http\Controllers\Frontend\SearchController;
use App\Http\Controllers\Frontend\ShareController;
use App\Http\Controllers\ProtectedImageController;
use App\Http\Controllers\RegionController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Middleware\AllowCrawlerOrAuth;
use App\Http\Middleware\EnforceCustomerState;
use App\Http\Middleware\EnsureProfileComplete;
use App\Models\Page;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/sitemap.xml', [HomeController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [HomeController::class, 'robots'])->name('robots');

// PRD 48.5: gerbang profil TIDAK lagi dipasang global. Keputusan pemilik 24 Des
// 2026 — gerbang hanya menjaga area jualan (katalog, detail produk, pencarian,
// dan alur keranjang/checkout); lihat dua grup route yang memakainya di bawah.
// Dashboard & halaman profil sengaja dibiarkan terbuka supaya user punya jalan
// keluar dari gerbang. Middleware ini no-op untuk tamu, admin, dan profil yang
// sudah lengkap; rute keluar-gerbang (edit profil, isi tanggal lahir, verifikasi
// email, logout) masuk daftar ALLOWED_ROUTES. Respons JSON (AJAX/Livewire/polling)
// dapat 409 + daftar kekurangan, bukan redirect HTML.
Route::get('/menyusul', ComingSoonController::class)->name('coming-soon');
// Halaman CMS publik (PRD 25/36) — daftar slug sumber tunggal di Page::STATIC_SLUGS.
foreach (Page::STATIC_SLUGS as $staticPage) {
    Route::get('/'.$staticPage, [PageController::class, 'show'])
        ->defaults('slug', $staticPage)
        ->name('page.'.$staticPage);
}

// Anti-hotlink (PRD 8.10)
Route::get('/protected-images/{filename}', [ProtectedImageController::class, 'show'])
    ->name('protected-images.show');

// File tayang dari storage privat (products/games/developers/hero-slides).
// URL /storage/* dibangkitkan Storage::url() untuk disk local; master originals/
// dan payment-proofs tetap tidak tayang (lihat ProtectedImageController::showFile).
Route::get('/storage/{path}', [ProtectedImageController::class, 'showFile'])
    ->where('path', '.+\.(?:jpe?g|png|webp|gif|avif|svg)$')
    ->name('storage.file');

// Bukti bayar (PRD 17.7) — folder payment-proofs saja, khusus admin (guest/non-admin 403).
// auth.session menyamakan semantik invalidasi dengan group /office: sesi yang diambil
// sebelum rotasi password mati juga di sini (temuan audit run-1 LOW).
Route::get('/office/payment-proofs/{path}', [ProtectedImageController::class, 'showPaymentProof'])
    ->middleware(['auth', 'auth.session', 'admin', 'no.store'])
    ->where('path', '.*')
    ->name('office.payment-proofs.show');

// Dropdown berantai alamat (PRD 7.3)
Route::prefix('api/regions')->group(function () {
    Route::get('/provinces', [RegionController::class, 'provinces'])->name('api.regions.provinces');
    Route::get('/regencies/{province}', [RegionController::class, 'regencies'])->name('api.regions.regencies');
    Route::get('/districts/{regency}', [RegionController::class, 'districts'])->name('api.regions.districts');
    Route::get('/villages/{district}', [RegionController::class, 'villages'])->name('api.regions.villages');
    Route::get('/postal-codes/{district}', [RegionController::class, 'postalCodes'])->name('api.regions.postalCodes');
});

/*
|--------------------------------------------------------------------------
| 2FA (PRD 8.3) — guest only
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/2fa/verify', [TwoFactorController::class, 'show'])->name('2fa.verify');
    Route::post('/2fa/verify', [TwoFactorController::class, 'verify'])->middleware('throttle:5,1')->name('2fa.verify.store');
    Route::post('/2fa/resend', [TwoFactorController::class, 'resend'])->middleware('throttle:5,1')->name('2fa.resend');
});

/*
|--------------------------------------------------------------------------
| Auth — guest only
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');

    Route::post('/login', [LoginController::class, 'store'])
        ->middleware(['honeypot', 'turnstile', 'throttle:login'])
        ->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');

    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware(['honeypot', 'turnstile', 'throttle:register'])
        ->name('register.store');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');

    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])
        ->middleware(['honeypot', 'turnstile', 'throttle:5,1'])
        ->name('password.email');

    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');

    Route::post('/reset-password', [ResetPasswordController::class, 'store'])
        ->middleware(['honeypot', 'turnstile', 'throttle:5,1'])
        ->name('password.update');
});

/*
|--------------------------------------------------------------------------
| Email verification
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::get('/email/verify', [VerifyEmailController::class, 'notice'])->name('verification.notice');

    Route::post('/email/resend', [VerifyEmailController::class, 'resend'])
        ->middleware('throttle:5,1')
        ->name('verification.resend');
});

Route::get('/email/verify/{id}/{hash}', [VerifyEmailController::class, 'verify'])
    ->middleware('amp.query')
    // amp.query dulu: link yang di-copy dari log email (HTML) membawa
    // "&amp;signature=..."; amp; diusir sebelum middleware signed menolaknya.
    ->middleware('signed')
    ->name('verification.verify');

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// PRD §52 v4.20: halaman publik program reseller (Sócio).
Route::get('/reseller', [ResellerController::class, 'show'])->name('reseller.show');
// Login Sócio: halaman sendiri (keputusan desain — jangan gabung di /login), form sama konteks beda.
Route::get('/reseller/masuk', [LoginController::class, 'createSocio'])->name('reseller.masuk');
// Form daftar Sócio: alur sendiri (row Customer langsung pending) — engine register dipakai ulang.
Route::get('/reseller/daftar', [ResellerController::class, 'daftar'])->name('reseller.daftar');
Route::post('/reseller/daftar', [ResellerController::class, 'storeDaftar'])
    ->middleware(['honeypot', 'turnstile', 'throttle:register'])
    ->name('reseller.daftar.store');
Route::post('/reseller/apply', [ResellerController::class, 'apply'])
    ->middleware(['auth', 'auth.session', 'throttle:5,1'])
    ->name('reseller.apply');

/*
|--------------------------------------------------------------------------
| Admin Panel (PRD 8/13/22) — auth + admin
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'auth.session', 'admin', 'no.store', \App\Http\Middleware\ResponseTimeMiddleware::class])->prefix('office')->name('office.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    // ── Reseller / Sócio (PRD §52 v4.21) — tanpa ACC/tolak manual ──
    Route::get('/reseller', [App\Http\Controllers\Admin\ResellerController::class, 'index'])->name('reseller.index');
    Route::post('/reseller/{user}/suspend', [App\Http\Controllers\Admin\ResellerController::class, 'suspend'])->name('reseller.suspend');
    Route::post('/reseller/{user}/aktifkan', [App\Http\Controllers\Admin\ResellerController::class, 'aktifkan'])->name('reseller.aktifkan');

    // ── Produk (PRD 22.6) ──
    Route::get('/products', [AdminProductController::class, 'index'])->name('products.index');
    Route::get('/products/create', [AdminProductController::class, 'create'])->name('products.create');
    Route::post('/products', [AdminProductController::class, 'store'])->name('products.store');
    Route::post('/products/bulk', [AdminProductController::class, 'bulk'])->name('products.bulk');
    // Export/import katalog — wajib SEBELUM /products/{product}/… agar tidak
    // tertangkap sebagai {product}.
    Route::get('/products/export', [AdminProductCatalogController::class, 'export'])->name('products.export');
    Route::post('/products/import', [AdminProductCatalogController::class, 'import'])->name('products.import');
    // Berkas contoh impor: bentuk CSV yang benar, tinggal diisi & diimpor.
    // Panduannya sendiri berupa modal di halaman produk (tanpa route baru).
    Route::get('/products/import-template', [AdminProductCatalogController::class, 'importTemplate'])->name('products.import-template');
    Route::get('/products/{product}/edit', [AdminProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{product}', [AdminProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [AdminProductController::class, 'destroy'])->name('products.destroy');
    Route::post('/products/{product}/duplicate', [AdminProductController::class, 'duplicate'])->name('products.duplicate');
    Route::post('/products/{product}/split-clone', [AdminProductController::class, 'splitClone'])->name('products.split-clone');
    Route::get('/products/{product}/preview', [AdminProductController::class, 'preview'])->name('products.preview');

    // Attribute
    Route::post('/products/{product}/attributes', [AdminProductController::class, 'saveAttributes'])->name('products.attributes');
    // Ganti nilai atribut + isi tabel varian sekaligus (satu transaksi).
    Route::post('/products/{product}/generate-variations', [AdminProductController::class, 'generateVariations'])
        ->name('products.generate-variations');

    // Varian
    Route::get('/products/{product}/variants-table', [AdminProductController::class, 'variantsTable'])->name('products.variants-table');
    Route::post('/products/{product}/variants-save', [AdminProductController::class, 'saveVariants'])->name('products.variants-save');
    Route::post('/products/{product}/variants', [AdminProductController::class, 'storeVariant'])->name('products.variants.store');
    Route::delete('/products/{product}/variants', [AdminProductController::class, 'destroyAllVariants'])->name('products.variants.destroy-all');
    Route::post('/products/{product}/variants/bulk-delete', [AdminProductController::class, 'bulkDeleteVariants'])->name('products.variants.bulk-delete');
    Route::put('/products/{product}/variants/{variant}', [AdminProductController::class, 'updateVariant'])->name('products.variants.update');
    Route::delete('/products/{product}/variants/{variant}', [AdminProductController::class, 'destroyVariant'])->name('products.variants.destroy');
    Route::post('/products/{product}/variants/bulk-price', [AdminProductController::class, 'bulkPrice'])->name('products.variants.bulk-price');
    Route::post('/products/{product}/variants/bulk-weight', [AdminProductController::class, 'bulkWeight'])->name('products.variants.bulk-weight');

    // ── Katalog pendukung ──
    Route::get('/games', [AdminGameController::class, 'index'])->name('games.index');
    Route::post('/games', [AdminGameController::class, 'store'])->name('games.store');
    Route::post('/games/bulk', [AdminGameController::class, 'bulk'])->name('games.bulk');
    Route::post('/games/bulk-assign', [AdminGameController::class, 'bulkAssign'])->name('games.bulk-assign');
    Route::post('/games/bulk-delete', [AdminGameController::class, 'bulkDelete'])->name('games.bulk-delete');
    Route::put('/games/{game}', [AdminGameController::class, 'update'])->name('games.update');
    Route::delete('/games/{game}', [AdminGameController::class, 'destroy'])->name('games.destroy');

    Route::get('/developers', [AdminDeveloperController::class, 'index'])->name('developers.index');
    Route::post('/developers', [AdminDeveloperController::class, 'store'])->name('developers.store');
    Route::post('/developers/bulk', [AdminDeveloperController::class, 'bulk'])->name('developers.bulk');
    Route::post('/developers/bulk-delete', [AdminDeveloperController::class, 'bulkDelete'])->name('developers.bulk-delete');
    Route::put('/developers/{developer}', [AdminDeveloperController::class, 'update'])->name('developers.update');
    Route::delete('/developers/{developer}', [AdminDeveloperController::class, 'destroy'])->name('developers.destroy');

    Route::get('/stores', [AdminStoreController::class, 'index'])->name('stores.index');
    Route::post('/stores', [AdminStoreController::class, 'store'])->name('stores.store');
    Route::post('/stores/bulk', [AdminStoreController::class, 'bulk'])->name('stores.bulk');
    Route::post('/stores/bulk-delete', [AdminStoreController::class, 'bulkDelete'])->name('stores.bulk-delete');
    Route::put('/stores/{store}', [AdminStoreController::class, 'update'])->name('stores.update');
    Route::delete('/stores/{store}', [AdminStoreController::class, 'destroy'])->name('stores.destroy');

    Route::get('/merch-categories', [AdminMerchCategoryController::class, 'index'])->name('merch-categories.index');
    Route::post('/merch-categories', [AdminMerchCategoryController::class, 'store'])->name('merch-categories.store');
    Route::post('/merch-categories/auto-generate', [AdminMerchCategoryController::class, 'autoGenerate'])->name('merch-categories.auto-generate');
    Route::post('/merch-categories/bulk', [AdminMerchCategoryController::class, 'bulk'])->name('merch-categories.bulk');
    Route::post('/merch-categories/bulk-delete', [AdminMerchCategoryController::class, 'bulkDelete'])->name('merch-categories.bulk-delete');
    Route::put('/merch-categories/{merch_category}', [AdminMerchCategoryController::class, 'update'])->name('merch-categories.update');
    Route::delete('/merch-categories/{merch_category}', [AdminMerchCategoryController::class, 'destroy'])->name('merch-categories.destroy');

    Route::get('/tags', [AdminTagController::class, 'index'])->name('tags.index');
    Route::post('/tags', [AdminTagController::class, 'store'])->name('tags.store');
    Route::put('/tags/{tag}', [AdminTagController::class, 'update'])->name('tags.update');
    Route::delete('/tags/{tag}', [AdminTagController::class, 'destroy'])->name('tags.destroy');

    // ── Transaksi ──
    Route::get('/progress-item', [AdminProgressItemController::class, 'index'])->name('progress-item.index');
    // bulk SEBELUM route {item} — biar 'bulk' tidak ke-banding sbg id item.
    Route::post('/progress-item/items/bulk', [AdminProgressItemController::class, 'bulkUpdate'])->name('progress-item.items.bulk');
    Route::post('/progress-item/items/{item}', [AdminProgressItemController::class, 'updateItem'])->name('progress-item.items.update');
    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/export', [AdminOrderController::class, 'exportCsv'])->name('orders.export');
    Route::get('/orders/inject', [AdminInjectOrderController::class, 'index'])->name('orders.inject');
    Route::post('/orders/inject', [AdminInjectOrderController::class, 'store'])->name('orders.inject.store');
    Route::post('/orders/bulk-status', [AdminOrderController::class, 'bulkStatus'])->name('orders.bulk-status');
    Route::get('/orders/{order:no_order}', [AdminOrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order:no_order}/tracking', [AdminOrderController::class, 'updateTracking'])->name('orders.tracking.update');
    Route::get('/orders/{order:no_order}/invoice', [AdminOrderController::class, 'invoice'])->name('orders.invoice');
    Route::get('/orders/{order:no_order}/packing-list', [AdminOrderController::class, 'packingList'])->name('orders.packing-list');
    Route::get('/orders/{order:no_order}/shipping-label', [AdminOrderController::class, 'shippingLabel'])->name('orders.shipping-label');
    Route::patch('/orders/{order:no_order}/status', [OrderStatusController::class, 'update'])->name('orders.status');
    Route::patch('/orders/{order:no_order}/customer', [AdminOrderController::class, 'updateCustomer'])->name('orders.customer');
    Route::post('/orders/{order:no_order}/pull-address', [AdminOrderController::class, 'pullAddress'])->name('orders.pull-address');
    Route::delete('/orders/{order:no_order}', [AdminOrderController::class, 'destroy'])->name('orders.destroy');
    Route::post('/orders/{order:no_order}/unlock-penalty', [AdminOrderController::class, 'unlockPenalty'])->name('orders.unlock-penalty');
    Route::post('/orders/{order:no_order}/hangus-permanent', [AdminOrderController::class, 'hangusPermanent'])->name('orders.hangus-permanent');

    // Pembayaran
    Route::post('/orders/{order:no_order}/payments/{payment}/verify', [OrderPaymentController::class, 'verify'])->name('payments.verify');
    Route::post('/orders/{order:no_order}/payments/{payment}/reject', [OrderPaymentController::class, 'reject'])->name('payments.reject');
    Route::get('/payments', [AdminPaymentController::class, 'index'])->name('payments.index');

    Route::get('/payment-methods', [AdminPaymentMethodController::class, 'index'])->name('payment-methods.index');
    Route::post('/payment-methods', [AdminPaymentMethodController::class, 'store'])->name('payment-methods.store');
    Route::put('/payment-methods/{paymentMethod}', [AdminPaymentMethodController::class, 'update'])->name('payment-methods.update');
    Route::delete('/payment-methods/{paymentMethod}', [AdminPaymentMethodController::class, 'destroy'])->name('payment-methods.destroy');

    // Refund
    Route::post('/orders/{order:no_order}/refund', [AdminRefundController::class, 'refund'])->name('orders.refund');
    Route::post('/orders/{order:no_order}/refund/full', [AdminRefundController::class, 'requestFull'])->name('orders.refund.full');
    Route::post('/orders/{order:no_order}/refund/partial', [AdminRefundController::class, 'requestPartial'])->name('orders.refund.partial');
    Route::post('/orders/{order:no_order}/refund/items', [AdminRefundController::class, 'refundItems'])->name('orders.refund.items');
    Route::get('/refunds', [AdminRefundController::class, 'index'])->name('refunds.index');
    Route::post('/refunds/{refund}/complete', [AdminRefundController::class, 'complete'])->name('refunds.complete');
    Route::post('/refunds/{refund}/reject', [AdminRefundController::class, 'reject'])->name('refunds.reject');

    // Search & Notifications (admin)
    Route::get('/search', [AdminSearchController::class, '__invoke'])->name('search');
    Route::post('/notifications/{notification}/read', [AdminNotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/read-all', [AdminNotificationController::class, 'readAll'])->name('notifications.read-all');

    // ── Email Templates ──
    Route::get('/email-templates', [AdminEmailTemplateController::class, 'index'])->name('email-templates.index');
    Route::post('/email-templates', [AdminEmailTemplateController::class, 'store'])->name('email-templates.store');
    Route::get('/email-templates/{emailTemplate}/preview', [AdminEmailTemplateController::class, 'preview'])->name('email-templates.preview');
    Route::post('/email-templates/preview-live', [AdminEmailTemplateController::class, 'previewLive'])->name('email-templates.preview-live');
    Route::post('/email-templates/{emailTemplate}/test-send', [AdminEmailTemplateController::class, 'testSend'])->name('email-templates.test-send');
    Route::put('/email-templates/{emailTemplate}', [AdminEmailTemplateController::class, 'update'])->name('email-templates.update');
    Route::delete('/email-templates/{emailTemplate}', [AdminEmailTemplateController::class, 'destroy'])->name('email-templates.destroy');

    // ── Spammers ──
    Route::get('/spammers', [AdminSpammerController::class, 'index'])->name('spammers.index');
    Route::post('/spammers', [AdminSpammerController::class, 'store'])->name('spammers.store');
    Route::post('/spammers/{spammer}/unblock', [AdminSpammerController::class, 'unblock'])->name('spammers.unblock');
    Route::delete('/spammers/ips/{spammerIp}', [AdminSpammerController::class, 'destroyIp'])->name('spammers.ips.destroy');

    // ── Pengguna ──
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/users/export', [AdminUserController::class, 'exportCsv'])->name('users.export');
    Route::post('/users/import', [AdminUserController::class, 'importCsv'])->name('users.import');
    Route::get('/customers/rank', [AdminCustomerRankController::class, 'index'])->name('customers.rank');
    Route::get('/customers/rank/export', [AdminCustomerRankController::class, 'export'])->name('customers.rank.export');
    Route::post('/users/{user}/gift', [AdminCustomerRankController::class, 'gift'])->name('users.gift');
    Route::get('/users/create', [AdminUserController::class, 'create'])->name('users.create');
    Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
    Route::post('/users/{user}/force-reset-password', [AdminUserController::class, 'forceResetPassword'])->name('users.force-reset-password');
    Route::post('/users/{user}/force-verify-email', [AdminUserController::class, 'forceVerifyEmail'])->name('users.force-verify-email');
    Route::post('/users/{user}/reset-view-quota', [AdminUserController::class, 'resetViewQuota'])->name('users.reset-view-quota');
    Route::post('/users/bulk-delete', [AdminUserController::class, 'bulkDestroy'])->name('users.bulk-destroy');
    Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
    Route::post('/users/{user}/forever-delete', [AdminUserController::class, 'foreverDelete'])->name('users.forever-delete');

    // ── Settings ──
    Route::get('/settings', [AdminSettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings', [AdminSettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/test-email', [AdminSettingsController::class, 'testEmail'])
        ->name('settings.test-email');

    // ── Desain Dokumen (Invoice & Packing List) ──
    Route::get('/document-design', [AdminDocumentDesignController::class, 'index'])->name('document-design.index');
    Route::post('/document-design', [AdminDocumentDesignController::class, 'update'])->name('document-design.update');

    // ── CMS Pages ──
    Route::get('/pages', [AdminPageController::class, 'index'])->name('pages.index');
    Route::get('/pages/create', [AdminPageController::class, 'create'])->name('pages.create');
    Route::post('/pages', [AdminPageController::class, 'store'])->name('pages.store');
    Route::get('/pages/{page}/edit', [AdminPageController::class, 'edit'])->name('pages.edit');
    Route::put('/pages/{page}', [AdminPageController::class, 'update'])->name('pages.update');
    Route::delete('/pages/{page}', [AdminPageController::class, 'destroy'])->name('pages.destroy');

    // Gambar untuk editor halaman CMS (Quill) — tanpa base64, disimpan di pages/.
    Route::post('/pages/assets', [PageAssetController::class, 'upload'])->name('pages.assets');

    // ── Preorder Builder ──
    Route::get('/preorder', [AdminPreorderPageController::class, 'index'])->name('preorder.index');
    Route::get('/preorder/create', [AdminPreorderPageController::class, 'create'])->name('preorder.create');
    Route::post('/preorder/assets', [AdminPreorderAssetController::class, 'upload'])->name('preorder.assets');
    Route::post('/preorder', [AdminPreorderPageController::class, 'store'])->name('preorder.store');
    Route::get('/preorder/{preorderPage}/edit', [AdminPreorderPageController::class, 'edit'])->name('preorder.edit');
    Route::put('/preorder/{preorderPage}', [AdminPreorderPageController::class, 'update'])->name('preorder.update');
    Route::delete('/preorder/{preorderPage}', [AdminPreorderPageController::class, 'destroy'])->name('preorder.destroy');

    // ── Hero Slides ──
    Route::get('/hero-slides', [AdminHeroSlideController::class, 'index'])->name('hero-slides.index');
    Route::post('/hero-slides', [AdminHeroSlideController::class, 'store'])->name('hero-slides.store');
    Route::put('/hero-slides/{heroSlide}', [AdminHeroSlideController::class, 'update'])->name('hero-slides.update');
    Route::delete('/hero-slides/{heroSlide}', [AdminHeroSlideController::class, 'destroy'])->name('hero-slides.destroy');

    // ── Vouchers ──
    Route::get('/vouchers', [AdminVoucherController::class, 'index'])->name('vouchers.index');
    Route::post('/vouchers', [AdminVoucherController::class, 'store'])->name('vouchers.store');
    Route::put('/vouchers/{voucher}', [AdminVoucherController::class, 'update'])->name('vouchers.update');
    Route::delete('/vouchers/{voucher}', [AdminVoucherController::class, 'destroy'])->name('vouchers.destroy');
    Route::post('/vouchers/{voucher}/issue', [AdminVoucherController::class, 'issue'])->name('vouchers.issue');
    Route::get('/vouchers/recipients', [AdminVoucherController::class, 'recipients'])->name('vouchers.recipients');
    Route::delete('/user-vouchers/{userVoucher}', [AdminVoucherController::class, 'revoke'])->name('user-vouchers.revoke');

    // Cart abandonment (tracking keranjang ditinggalkan)
    Route::get('/cart-abandonments', [CartAbandonmentController::class, 'index'])->name('cart-abandonments.index');
    // CRM Pelanggan Pasif (keputusan desain): daftar + kirim win-back.
    Route::get('/crm', [CrmController::class, 'index'])->name('crm.index');
    Route::post('/crm/{user}/winback', [CrmController::class, 'send'])->name('crm.winback');
    Route::post('/cart-abandonments/{user}/remind', [CartAbandonmentController::class, 'remind'])->name('cart-abandonments.remind');
    Route::delete('/cart-abandonments/{user}', [CartAbandonmentController::class, 'expire'])->name('cart-abandonments.expire');

    // ── Laporan ──
    Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/sales-chart', [AdminReportController::class, 'salesChart'])->name('reports.sales-chart');
    Route::get('/reports/export', [AdminReportController::class, 'export'])->name('reports.export');

    // ── Split Box ──
    Route::get('/split-boxes/{split_box}/batches', [AdminSplitBoxBatchController::class, 'batches'])
        ->name('split-boxes.batches');
    Route::post('/split-box-batches/{split_box_batch}/close-refund', [AdminSplitBoxBatchController::class, 'closeRefund'])
        ->name('split-box-batches.close-refund');

    // ── Logs ──
    Route::get('/admin-logs', [AdminLogController::class, 'admin'])->name('admin-logs');
    Route::get('/auth-logs', [AdminLogController::class, 'auth'])->name('auth-logs');
    Route::get('/activity-logs', [AdminLogController::class, 'activity'])->name('activity-logs');
    Route::get('/logs/export', [AdminLogController::class, 'export'])->name('logs.export');
});

/*
|--------------------------------------------------------------------------
| Cart, Checkout, Orders (PRD 16) — butuh login
|--------------------------------------------------------------------------
| EnsureProfileComplete HANYA menempel di grup keranjang/checkout/pesanan —
| bukan di seluruh grup auth — karena pintu "jajan" inilah yang butuh profil
| lengkap. Dashboard & halaman profil tetap terbuka (keputusan pemilik 24 Des
| 2026: gerbang cukup di area katalog & produk, bukan seluruh area login).
*/
Route::middleware(['auth', 'auth.session'])->group(function () {
    // PRD 7.9: pelanggan Blocked tidak boleh berbelanja sama sekali — dashboard tetap terbuka.
    Route::middleware([EnforceCustomerState::class, EnsureProfileComplete::class])->group(function () {
        Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
        Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
        Route::patch('/cart/{cart}', [CartController::class, 'update'])->name('cart.update');
        Route::delete('/cart/{cart}', [CartController::class, 'destroy'])->name('cart.destroy');

        Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
        Route::post('/checkout/summary', [CheckoutController::class, 'summary'])->name('checkout.summary');
        Route::post('/checkout/validate-voucher', [CheckoutController::class, 'validateVoucher'])->name('checkout.validate-voucher');
        Route::post('/checkout', [CheckoutController::class, 'store'])
            ->middleware('checkout.ready')
            ->name('checkout.store');

        // Area pesanan pelanggan berada di /profile/orders (keputusan pemilik — lihat doc/CHANGELOG.md).
        // Nama route tidak berubah, jadi semua route('orders.*') tetap valid.
        Route::get('/profile/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/profile/orders/{order:no_order}/pay', [OrderController::class, 'pay'])->name('orders.pay');
        Route::patch('/profile/orders/{order:no_order}/payment-options', [OrderController::class, 'updatePaymentOptions'])
            ->name('orders.payment-options.update');
        Route::get('/profile/orders/{order:no_order}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('/profile/orders/{order:no_order}/payments', [OrderController::class, 'storePayment'])
            ->middleware('checkout.ready')
            ->name('orders.payments.store');
        Route::get('/profile/orders/{order:no_order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
        Route::get('/profile/orders/{order:no_order}/receipt', [OrderController::class, 'receipt'])->name('orders.receipt');
    });

    // Legacy redirect: link /orders/... di email/notifikasi yang sudah terkirim sebelum
    // pemindahan ke /profile/orders (keputusan pemilik). 302 — bisa di-301 saat produksi.
    Route::redirect('/orders/{no_order}', '/profile/orders/{no_order}', 302);
    Route::redirect('/orders/{no_order}/pay', '/profile/orders/{no_order}/pay', 302);
    Route::redirect('/orders/{no_order}/invoice', '/profile/orders/{no_order}/invoice', 302);
    Route::redirect('/orders/{no_order}/receipt', '/profile/orders/{no_order}/receipt', 302);
    Route::redirect('/orders', '/profile/orders', 302);

    Route::get('/dashboard', [ProfileController::class, 'show'])->name('dashboard');
    Route::get('/profile', fn () => redirect()->route('dashboard'));
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/edit', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::get('/profile/complete', [ProfileController::class, 'complete'])->name('profile.complete');
    Route::post('/profile/complete', [ProfileController::class, 'storeComplete'])->name('profile.complete.store');
    Route::get('/profile/koin', [ProfileController::class, 'coins'])->name('profile.coins');
    Route::get('/profile/wallet', [ProfileController::class, 'wallet'])->name('profile.wallet');
    Route::post('/profile/vouchers/{voucher}/claim', [ProfileController::class, 'claimVoucher'])->name('profile.vouchers.claim');
    Route::get('/profile/undang', [ProfileController::class, 'referral'])->name('profile.referral');

    // Notifikasi user
    Route::get('/profile/notifications', [ProfileController::class, 'notifications'])->name('profile.notifications');
    Route::get('/profile/notifications/unread-count', [ProfileController::class, 'unreadCount'])->name('profile.notifications.unread-count');
    Route::post('/profile/notifications/{notification}/read', [ProfileController::class, 'readNotification'])->name('profile.notifications.read');
    Route::post('/profile/notifications/read-all', [ProfileController::class, 'readAllNotifications'])->name('profile.notifications.read-all');

    Route::post('/profile/tour-seen', [ProfileController::class, 'markTourSeen'])->name('profile.tour-seen');

    // Keputusan desain: ajakan follow sosmed — klaim +1 koin per platform
    // (sekali guard per platform) & tutup modal (Lewati/X) gak muncul lagi.
    Route::post('/profile/social-follow/{platform}', [ProfileController::class, 'claimSocialFollow'])->name('profile.social-follow.claim');
    Route::post('/profile/social-follow-seen', [ProfileController::class, 'dismissSocialFollow'])->name('profile.social-follow.seen');

    // Absen harian: +1 koin/hari, bonus +3 di hari ke-7 cycle (bebas untuk semua state user).
    Route::post('/checkin', [CheckInController::class, 'store'])->name('checkin.store');

    Route::post('/share/{product:slug}', [ShareController::class, 'store'])->name('share.store');
});

/*
|--------------------------------------------------------------------------
| Katalog (PRD 13.8 + 8.8) — crawler boleh baca untuk SEO, manusia wajib login
|--------------------------------------------------------------------------
| PRD 48.5: gerbang profil juga menempel di sini — katalog & detail produk
| adalah area "jajan", jadi profil wajib lengkap dulu. Crawler tetap lolos
| lewat AllowCrawlerOrAuth (indexing SEO tidak boleh ikut tertahan).
*/
Route::middleware([AllowCrawlerOrAuth::class, EnforceCustomerState::class, EnsureProfileComplete::class])->group(function () {
    // ═══ Static routes DULU ═══
    Route::get('/search', [SearchController::class, 'index'])->middleware('throttle:30,1')->name('search');
    Route::get('/semua-produk', [CatalogController::class, 'allProducts'])->name('catalog.all');

    // ═══ Baru wildcard routes ═══
    Route::get('/developer/{developer:slug}', [CatalogController::class, 'developer'])
        ->name('catalog.developer');

    Route::get('/{game:slug}/kategori/{category:slug}', [CatalogController::class, 'category'])
        ->withoutScopedBindings()
        ->name('catalog.category');

    Route::get('/{game:slug}/{product:slug}', [ProductController::class, 'show'])
        ->name('product.show');
});

// 'preorder-baru' kini punya route bernama sendiri SEBELUM catch-all 'catalog.game'
// (nama itu dipakai route('catalog.game') untuk link game, jadi tidak bisa diganti).
// Tanpa ini, /preorder-baru match catch-all → routeIs('catalog.game') membuat item
// navbar "Games" menyala biru + LogUserActivity salah mencatat "Membuka katalog game".
Route::get('/preorder-baru', [PublicSlugController::class, 'show'])
    ->defaults('slug', 'preorder-baru')
    ->name('page.preorder-baru');

Route::get('/{slug}', [PublicSlugController::class, 'show'])->name('catalog.game');
