<?php

use App\Models\EmailTemplate;
use App\Models\Game;
use App\Models\Product;
use App\Models\User;
use App\Notifications\GameUpdateNotification;
use Database\Seeders\EmailTemplateSeeder;
use Illuminate\Support\Facades\Notification;

function crmCustomer(string $email): User
{
    return User::factory()->create([
        'email' => $email,
        'role' => 'customer',
        'email_verified_at' => now(),
    ]);
}

function crmAdminUser(): User
{
    return User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
}

test('crm:game-updates mengirim ke SEMUA customer (crush/mvp/ons) — admin tidak', function () {
    Notification::fake();

    $game = Game::factory()->create(['name' => 'Tears of Themis', 'slug' => 'tot']);
    Product::factory()->create(['game_id' => $game->id, 'name' => 'ToT Badge Evelyn', 'is_active' => true, 'created_at' => now()->subDays(2)]);

    $crush = crmCustomer('crush@example.com');
    $mvp = crmCustomer('mvp@example.com');
    $admin = crmAdminUser();

    $this->artisan('crm:game-updates')->assertSuccessful();

    Notification::assertSentTo([$crush, $mvp], GameUpdateNotification::class);
    Notification::assertNotSentTo($admin, GameUpdateNotification::class);
});

test('grid berisi nama + harga final; draft diabaikan; dedup cache jalan', function () {
    Notification::fake();

    $game = Game::factory()->create(['name' => 'Reverse 1999', 'slug' => 'rev99']);
    Product::factory()->create(['game_id' => $game->id, 'name' => 'Rev99 Poster Vol.2', 'is_active' => true, 'created_at' => now()->subDays(2)]);
    Product::factory()->create(['game_id' => $game->id, 'name' => 'Draft Nyasar', 'is_active' => false, 'created_at' => now()->subDays(2)]);

    $cust = crmCustomer('cust@example.com');

    $this->artisan('crm:game-updates')->assertSuccessful();

    Notification::assertSentTo($cust, function (GameUpdateNotification $n) {
        return $n->gameName === 'Reverse 1999'
            && collect($n->products)->pluck('name')->contains('Rev99 Poster Vol.2')
            && collect($n->products)->doesntContain('name', 'Draft Nyasar')
            && collect($n->products)->every(fn ($p) => $p['price_idr'] > 0);
    });

    // Run kedua — cache last-run → produk yang sama tidak dikirim ulang.
    $this->artisan('crm:game-updates')->assertSuccessful();
    Notification::assertSentTimes(GameUpdateNotification::class, 1);
});

test('dry-run tidak mengirim apa pun', function () {
    Notification::fake();

    $game = Game::factory()->create();
    Product::factory()->create(['game_id' => $game->id, 'is_active' => true, 'created_at' => now()->subDays(2)]);
    $cust = crmCustomer('dry@example.com');

    $this->artisan('crm:game-updates', ['--dry-run' => true])->assertSuccessful();

    Notification::assertNothingSent();
});

test('template game_update terdaftar (27 template)', function () {
    $this->seed(EmailTemplateSeeder::class);

    expect(EmailTemplate::where('code', 'game_update')->where('body', 'like', '%{{produk_grid}}%')->exists())->toBeTrue()
        ->and(EmailTemplate::count())->toBe(27);
});
