<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\EmailTemplate;
use App\Services\Mail\EmailTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class EmailTemplateController extends Controller
{
    /**
     * Tipe email bawaan sistem — katalog PRD 24.2 (EmailTemplateSeeder::TEMPLATES)
     * plus pemetaan pemakaian Notification::override(). Bentukan ala WooCommerce:
     * daftar tipe bergrup di kiri, editor + preview di kanan.
     *
     * @var array<string, array{label: string, description: string, group: string}>
     */
    public const KNOWN_TYPES = [
        'order_created' => [
            'label' => 'Pesanan Dibuat',
            'description' => 'Dikirim ke pelanggan begitu pesanan dibuat (pembayaran penuh atau DP).',
            'group' => 'Pesanan',
        ],
        'payment_verified' => [
            'label' => 'Pembayaran Terverifikasi',
            'description' => 'Bukti transfer disetujui — pesanan lanjut diproses.',
            'group' => 'Pesanan',
        ],
        'payment_rejected' => [
            'label' => 'Pembayaran Ditolak',
            'description' => 'Bukti transfer ditolak admin; pelanggan perlu unggah ulang.',
            'group' => 'Pesanan',
        ],
        'order_status_changed' => [
            'label' => 'Status Pesanan Berubah',
            'description' => 'Dikirim setiap status pesanan berlanjut (Dikemas, Dikirim, dst.).',
            'group' => 'Pesanan',
        ],
        'order_completed' => [
            'label' => 'Pesanan Selesai',
            'description' => 'Pesanan tuntas — ucapkan terima kasih ke pelanggan.',
            'group' => 'Pesanan',
        ],
        'settlement_reminder' => [
            'label' => 'Pengingat Pelunasan',
            'description' => 'Sisa DP belum dibayar — ingatkan sebelum batas waktu.',
            'group' => 'Pesanan',
        ],
        'order_hangus' => [
            'label' => 'Pesanan Hangus',
            'description' => 'Batas 7 hari terlewat — pesanan hangus permanen.',
            'group' => 'Pesanan',
        ],
        'welcome' => [
            'label' => 'Selamat Datang',
            'description' => 'Sapaan pertama setelah akun dibuat.',
            'group' => 'Akun',
        ],
        'verify_email' => [
            'label' => 'Verifikasi Email',
            'description' => 'Email aktivasi akun saat daftar.',
            'group' => 'Akun',
        ],
        'reset_password' => [
            'label' => 'Atur Ulang Kata Sandi',
            'description' => 'Tautan atur ulang kata sandi.',
            'group' => 'Akun',
        ],
        'state_warning_h7' => [
            'label' => 'Peringatan Status Akun (H-7)',
            'description' => 'Akun akan turun status dalam 7 hari — ingatkan untuk pesan lagi.',
            'group' => 'Akun',
        ],
        'state_changed' => [
            'label' => 'Status Akun Berubah',
            'description' => 'Turun/naik tier (MVP, Crush, dsb).',
            'group' => 'Akun',
        ],
        'crush_deleted' => [
            'label' => 'Akun Crush Dihapus',
            'description' => 'Akun lama yang tidak aktif dihapus otomatis oleh sistem.',
            'group' => 'Akun',
        ],
        'spammer_blocked' => [
            'label' => 'Akun Diblokir',
            'description' => 'Email ditandai spammer — akses diblokir.',
            'group' => 'Akun',
        ],
        'coin_earned' => [
            'label' => 'Koin Bertambah',
            'description' => 'Koin masuk dari share/referral/bonus.',
            'group' => 'Koin & Voucher',
        ],
        'coin_expiring' => [
            'label' => 'Koin Akan Kedaluwarsa',
            'description' => 'Koin segera hangus — ingatkan dipakai.',
            'group' => 'Koin & Voucher',
        ],
        'voucher_received' => [
            'label' => 'Voucher Diterima',
            'description' => 'Voucher baru masuk ke akun pelanggan.',
            'group' => 'Koin & Voucher',
        ],
        'voucher_expiring' => [
            'label' => 'Voucher Akan Kedaluwarsa',
            'description' => 'Voucher segera kedaluwarsa.',
            'group' => 'Koin & Voucher',
        ],
        'birthday_reward' => [
            'label' => 'Hadiah Ulang Tahun',
            'description' => 'Bonus ulang tahun dikirim otomatis oleh sistem.',
            'group' => 'Koin & Voucher',
        ],
        'referral_reward' => [
            'label' => 'Bonus Referral',
            'description' => 'Koin untuk pemilik kode undangan.',
            'group' => 'Koin & Voucher',
        ],
        'referee_reward' => [
            'label' => 'Bonus Undangan',
            'description' => 'Koin untuk pengguna kode undangan.',
            'group' => 'Koin & Voucher',
        ],
        'cs_reply' => [
            'label' => 'Balasan CS',
            'description' => 'Balasan tim kami ke pelanggan.',
            'group' => 'Layanan Pelanggan',
        ],
        'cs_followup' => [
            'label' => 'Tindak Lanjut Pesanan',
            'description' => 'Tindak lanjut CS untuk pesanan tertentu.',
            'group' => 'Layanan Pelanggan',
        ],
        'cart_reminder' => [
            'label' => 'Pengingat Keranjang',
            'description' => 'Keranjang ditinggalkan — dikirim otomatis oleh sistem.',
            'group' => 'Lainnya',
        ],
        'user_gift_notification' => [
            'label' => 'Gift dari Admin',
            'description' => 'Admin mengirim koin/voucher/gift box ke pelanggan.',
            'group' => 'Lainnya',
        ],
        'admin_otp' => [
            'label' => 'OTP Admin',
            'description' => 'Kode verifikasi saat kamu login ke /office.',
            'group' => 'Khusus Admin',
        ],
        'admin_payment_notification' => [
            'label' => 'Notifikasi Admin: Bukti Bayar',
            'description' => 'Pelanggan mengunggah bukti transfer — perlu verifikasi.',
            'group' => 'Khusus Admin',
        ],
    ];

    public function index(Request $request): View
    {
        $templates = EmailTemplate::get()->keyBy('code');

        // Tipe bawaan selalu tampil di list; template kustom tanpa kode bawaan ikut di bawah.
        $items = [];
        foreach (self::KNOWN_TYPES as $code => $meta) {
            $items[$code] = $meta + ['template' => $templates->get($code), 'custom' => false];
        }
        foreach ($templates as $template) {
            if (! isset(self::KNOWN_TYPES[$template->code])) {
                $items[$template->code] = [
                    'label' => \Illuminate\Support\Str::headline($template->code),
                    'description' => 'Template kustom (dibuat admin, tanpa tipe bawaan).',
                    'group' => 'Kustom',
                    'template' => $template,
                    'custom' => true,
                ];
            }
        }

        $requested = (string) $request->query('code', '');
        $selected = $requested !== '' && isset($items[$requested]) ? $requested : array_key_first($items);

        return view('admin.email-templates.index', [
            'items' => $items,
            'selected' => $selected,
            'allVars' => EmailTemplateService::VARIABLES,
        ]);
    }

    /**
     * Preview sisi-simpan (GET, data contoh): email utuh ala yang terkirim.
     */
    public function preview(EmailTemplate $emailTemplate, EmailTemplateService $templates): Response
    {
        // Pratinjau = layout yang PERSIS terkirim (mail.branded via service) —
        // umpan pemilik 6 Des: yang dilihat admin harus sama dengan yang
        // diterima customer, bukan frame tiruan.
        return response($templates->previewHtml($emailTemplate));
    }

    /**
     * Preview live (POST): merender draf di editor tanpa harus simpan dulu.
     */
    public function previewLive(Request $request, EmailTemplateService $templates): Response
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            // Kode template yang disunting — supaya sampel pratinjau membawa
            // data terstruktur yang sama dengan pengiriman nyata (gambar item +
            // rincian untuk order_created; umpan pemilik 11 Des).
            'code' => ['nullable', 'string', 'max:64'],
        ]);

        $draft = new EmailTemplate($data);
        $draft->code = $data['code'] ?? null;

        // Preview live = layout yang PERSIS terkirim (previewHtml) — bukan frame
        // sederhana. Umpan pemilik 11 Des: pratinjau harus menunjukkan gambar item
        // + rincian pesanan untuk template order (previewSimpleHtml membuang data
        // terstruktur, bikin pratinjau kelihatan polos padahal email asli lengkap).
        return response($templates->previewHtml($draft));
    }

    public function testSend(Request $request, EmailTemplate $emailTemplate, EmailTemplateService $templates): RedirectResponse
    {
        $admin = $request->user();

        // Test send = HTML utuh yang sama dengan pengiriman nyata (umpan pemilik 6 Des).
        Mail::html($templates->previewHtml($emailTemplate), fn ($message) => $message
            ->to($admin->email)
            ->subject('[TEST] '.$emailTemplate->subject)
            ->from((string) config('mail.from.address', 'no-reply@mercatoria.id'), (string) config('mail.from.name', 'Mercatoria')));
        AdminLog::record($admin, 'test_send', 'EmailTemplate', $emailTemplate->id, null, ['to' => $admin->email], 'Test send template email');

        return redirect()
            ->route('office.email-templates.index', ['code' => $emailTemplate->code])
            ->with('status', 'Email test dikirim ke '.$admin->email.'.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateTemplate($request);
        $data['is_active'] = $request->boolean('is_active');

        $template = EmailTemplate::create($data);
        AdminLog::record($request->user(), 'create', 'EmailTemplate', $template->id, null, $this->loggable($data), 'Tambah template email');

        return redirect()
            ->route('office.email-templates.index', ['code' => $template->code])
            ->with('status', 'Template email dibuat.');
    }

    public function update(Request $request, EmailTemplate $emailTemplate): RedirectResponse
    {
        $data = $this->validateTemplate($request, $emailTemplate);
        $data['is_active'] = $request->boolean('is_active');

        [$old, $new] = AdminLog::diff($emailTemplate, array_keys($data), $data);
        $oldLoggable = $this->loggable(is_array($old) ? $old : []);
        $newLoggable = $this->loggable($data);
        $emailTemplate->update($data);
        AdminLog::record($request->user(), 'update', 'EmailTemplate', $emailTemplate->id, $oldLoggable, $newLoggable, 'Ubah template email');

        return redirect()
            ->route('office.email-templates.index', ['code' => $emailTemplate->code])
            ->with('status', 'Template email diperbarui.');
    }

    public function destroy(Request $request, EmailTemplate $emailTemplate): RedirectResponse
    {
        AdminLog::record($request->user(), 'delete', 'EmailTemplate', $emailTemplate->id, $emailTemplate->only(['code', 'subject']), null, 'Hapus template email');
        $emailTemplate->delete();

        return redirect()->route('office.email-templates.index')->with('status', 'Template email dihapus — tipe bawaan kembali memakai pesan default.');
    }

    /**
     * Snapshot untuk log: isi HTML tidak ikut dicatat — panjangnya saja —
     * supaya kolom Perubahan terbaca manusia, bukan deretan tag & placeholder.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function loggable(array $data): array
    {
        $loggable = $data;
        if (array_key_exists('body', $loggable) && is_string($loggable['body'])) {
            $loggable['body'] = '(isi lengkap di editor — '.mb_strlen($loggable['body']).' karakter)';
        }

        return $loggable;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateTemplate(Request $request, ?EmailTemplate $template = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:64', $template ? 'unique:email_templates,code,'.$template->id : 'unique:email_templates,code'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
        ]);

        // XSS: sanitasi konten HTML email saat simpan.
        $data['body'] = clean_html($data['body']);

        return $data;
    }

}
