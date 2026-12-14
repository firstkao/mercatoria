<?php

use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\AdminOtpNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Notification;

test('order baru mengirim email konfirmasi lewat template & tercatat email_logs', function () {
    Mail::fake();
    $user = User::factory()->create();
    [$user, $order] = placeTestOrder($user);

    $log = EmailLog::sole();

    expect($log->recipient_email)->toBe($user->email)
        ->and($log->template_code)->toBe('order_created')
        ->and($log->status)->toBe('sent');
});

test('pause customer emails menahan email order (suppressed_maintenance)', function () {
    // Kill-switch kini menahan di listener MessageSending (PRD 24.5) —
    // bukan gate manual di send-site, supaya email tetap tercatat di email_logs.
    // Tanpa Mail::fake(): fake menelan event MessageSending (lihat EmailKillSwitchTest).
    Setting::updateOrCreate(
        ['key' => 'pause_customer_emails'],
        ['value' => '1', 'type' => 'bool', 'group' => 'email', 'description' => 'test']
    );

    $user = User::factory()->create();
    [$user, $order] = placeTestOrder($user);

    $log = EmailLog::sole();

    expect($log->recipient_email)->toBe($user->email)
        ->and($log->status)->toBe('suppressed_maintenance')
        ->and($log->template_code)->toBe('order_created')
        ->and(EmailLog::where('status', 'sent')->exists())->toBeFalse();
});

test('email verifikasi tetap terkirim walau pause aktif', function () {
    Notification::fake();
    Setting::create(['key' => 'pause_customer_emails', 'value' => '1', 'type' => 'bool', 'group' => 'email', 'description' => 'test']);

    $this->post('/register', registerPayload(['email' => 'tetap@example.com']))
        ->assertRedirect('/email/verify');

    $user = User::where('email', 'tetap@example.com')->firstOrFail();
    Notification::assertSentTo($user, VerifyEmailNotification::class);
});

test('template aktif = 1 html utuh (desain bermerek) + 1 text polos — bukan html dobel', function () {
    // Bug dari log 4 Des: body template HTML ditumpuk ke ->line() sehingga Laravel
    // membungkusnya dengan layout default (2 desain campur) dan part text/plain
    // berisi HTML mentah — viewer email menampilkan badan dobel.
    config(['mail.default' => 'array']);

    EmailTemplate::factory()->create([
        'code' => 'admin_otp',
        'subject' => 'Kode OTP Admin Mercatoria',
        'is_active' => true,
        'body' => 'Kode OTP admin {{nama_toko}}: {{link}}. Berlaku 5 menit. Jangan bagikan ke siapa pun.',
    ]);

    $user = User::factory()->admin()->create(['email' => 'admin@mercatoria.id']);
    $user->notify(new AdminOtpNotification('123456'));

    $messages = app(MailManager::class)->mailer('array')->getSymfonyTransport()->messages();
    $email = $messages->last()->getOriginalMessage();

    $html = (string) $email->getHtmlBody();
    $text = (string) $email->getTextBody();

    expect($html)
        ->toContain('#635EE2')                          // garis aksen brand
        ->toContain('#F4F5F7')                          // latar desain bermerek
        ->toContain('Kode OTP admin Mercatoria: 123456')// konten template tampil
        ->not->toContain('box-sizing: border-box; position: relative') // wrapper default Laravel tidak ikut
        ->and($text)->not->toContain('<')               // text/plain benar-benar teks polos
        ->and($text)->toContain('123456')
        ->and($text)->toContain('Jangan bagikan');
});
