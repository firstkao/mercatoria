<?php

use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Models\Order;
use App\Models\User;
use App\Notifications\WinbackNotification;
use Database\Seeders\EmailTemplateSeeder;
use Illuminate\Support\Facades\Notification;

function crmUser(string $email): User
{
    return User::factory()->create([
        'email' => $email,
        'role' => 'customer',
        'email_verified_at' => now(),
    ]);
}

test('crm:winback mengirim email ke pelanggan pasif — yang segar & admin & duplikat terbaru gak diemail', function () {
    Notification::fake();

    // Pasif: order terakhir 100 hari (batas default 90).
    $pasif = crmUser('pasif@example.com');
    Order::factory()->create(['user_id' => $pasif->id, 'created_at' => now()->subDays(100)]);

    // Segar: order 10 hari — tidak diemail.
    $segar = crmUser('segar@example.com');
    Order::factory()->create(['user_id' => $segar->id, 'created_at' => now()->subDays(10)]);

    // Pasif tapi baru diemail win-back 10 hari lalu (anti-spam 60 hari).
    $antiSpam = crmUser('antispam@example.com');
    Order::factory()->create(['user_id' => $antiSpam->id, 'created_at' => now()->subDays(100)]);
    $log = new EmailLog(['recipient_email' => 'antispam@example.com', 'template_code' => 'winback', 'subject' => 'x']);
    $log->forceFill(['created_at' => now()->subDays(10)])->save();

    // Admin dengan order lama — admin bukan sasaran CRM.
    $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
    Order::factory()->create(['user_id' => $admin->id, 'created_at' => now()->subDays(200)]);

    $this->artisan('crm:winback')->assertSuccessful();

    Notification::assertSentTo($pasif, WinbackNotification::class);
    Notification::assertNotSentTo($segar, WinbackNotification::class);
    Notification::assertNotSentTo($antiSpam, WinbackNotification::class);
    Notification::assertNotSentTo($admin, WinbackNotification::class);
});

test('crm:winback hanya order gagal = bukan riwayat belanja — user tanpa interaksi gak diemail', function () {
    Notification::fake();

    // Hanya pernah punya order gagal 200 hari lalu → bukan pelanggan pasif, biarkan.
    $hanyaGagal = crmUser('gagalkadung@example.com');
    Order::factory()->create(['user_id' => $hanyaGagal->id, 'status' => 'pembayaran_gagal', 'created_at' => now()->subDays(200)]);

    $this->artisan('crm:winback')->assertSuccessful();

    Notification::assertNotSentTo($hanyaGagal, WinbackNotification::class);
});

test('dry-run tidak mengirim apa pun', function () {
    Notification::fake();

    $pasif = crmUser('pasif-dry@example.com');
    Order::factory()->create(['user_id' => $pasif->id, 'created_at' => now()->subDays(120)]);

    $this->artisan('crm:winback', ['--dry-run' => true])->assertSuccessful();

    Notification::assertNothingSent();
});

test('template winback terdaftar di seeder (26 template)', function () {
    $this->seed(EmailTemplateSeeder::class);

    expect(EmailTemplate::where('code', 'winback')->whereNotNull('body')->exists())->toBeTrue()
        ->and(EmailTemplate::count())->toBe(26);
});

test('halaman CRM menampilkan pelanggan pasif + status emailnya, dan kirim manual berfungsi', function () {
    Notification::fake();

    $pasif = crmUser('pasif-page@example.com');
    Order::factory()->create(['user_id' => $pasif->id, 'created_at' => now()->subDays(150)]);

    $admin = User::factory()->admin()->create();

    $res = $this->actingAs($admin)->get(route('office.crm.index'));
    $res->assertOk()
        ->assertSee('pasif-page@example.com')
        ->assertSee('Belum diemail');

    // Kirim manual → notification terkirim + tercatat di log admin.
    $this->actingAs($admin)->post(route('office.crm.winback', $pasif))->assertRedirect();

    Notification::assertSentTo($pasif, WinbackNotification::class);

    $this->actingAs($admin)->get(route('office.crm.index'))
        ->assertOk()
        ->assertSee('Kirim');
});
