<?php

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

function dumpAlignPage(string $name, string $html): void
{
    if (preg_match('/<link[^>]*href="([^"]*app-[^"]*\.css[^"]*)"/', $html, $m)) {
        $cssPath = preg_replace('#^https?://[^/]+#', '', $m[1]);
        $cssPath = public_path(ltrim($cssPath, '/'));
        if (is_file($cssPath)) {
            $html = preg_replace('/<link[^>]*app-[^>]*\.css[^>]*>/', '<style>'.File::get($cssPath).'</style>', $html);
        }
    }
    $html = preg_replace('/<script[^>]*src="[^"]*@vite[^"]*"[^>]*><\/script>/', '', $html);
    File::put(storage_path("framework/align-{$name}.html"), $html);
}

it('dumps align pages', function () {
    File::ensureDirectoryExists(storage_path('framework'));

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    dumpAlignPage('vouchers', $this->get('/office/vouchers')->getContent());
    dumpAlignPage('users', $this->get('/office/users')->getContent());
    dumpAlignPage('games', $this->get('/office/games')->getContent());
    dumpAlignPage('developers', $this->get('/office/developers')->getContent());
    dumpAlignPage('tags', $this->get('/office/tags')->getContent());
    dumpAlignPage('merch-categories', $this->get('/office/merch-categories')->getContent());
    dumpAlignPage('payment-methods', $this->get('/office/payment-methods')->getContent());
    dumpAlignPage('refunds', $this->get('/office/refunds')->getContent());
    dumpAlignPage('cart-abandonments', $this->get('/office/cart-abandonments')->getContent());
    dumpAlignPage('split-batches', $this->get(route('office.split-boxes.batches', splitBoxFixture()['splitBox']))->getContent());
    dumpAlignPage('spammers', $this->get('/office/spammers')->getContent());
    dumpAlignPage('products', $this->get('/office/products')->getContent());
    dumpAlignPage('customers-rank', $this->get('/office/customers/rank')->getContent());
    dumpAlignPage('payments', $this->get('/office/payments')->getContent());
    dumpAlignPage('stores', $this->get('/office/stores')->getContent());
    dumpAlignPage('hero-slides', $this->get('/office/hero-slides')->getContent());

    expect(true)->toBeTrue();
});

it('dumps users pagination with data', function () {
    File::ensureDirectoryExists(storage_path('framework'));
    $admin = User::factory()->admin()->create();
    Product::factory()->count(32)->create();
    $html = $this->actingAs($admin)->get('/office/products')->getContent();
    if (preg_match('/<link[^>]*href="([^"]*app-[^"]*\.css[^"]*)"/', $html, $m)) {
        $cssPath = preg_replace('#^https?://[^/]+#', '', $m[1]);
        $cssPath = public_path(ltrim($cssPath, '/'));
        if (is_file($cssPath)) {
            $html = preg_replace('/<link[^>]*app-[^>]*\.css[^>]*>/', '<style>'.File::get($cssPath).'</style>', $html);
        }
    }
    $html = preg_replace('/<script[^>]*src="[^"]*@vite[^"]*"[^>]*><\/script>/', '', $html);
    File::put(storage_path('framework/align-products-pagination.html'), $html);
    expect(true)->toBeTrue();
});
