<?php

namespace App\Services\Mail;

use App\Models\EmailTemplate;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Log;

class EmailTemplateService
{
    /**
     * Placeholder standar PRD 24.4.
     *
     * @var array<int, string>
     */
    public const VARIABLES = ['nama_user', 'email', 'no_hp', 'no_order', 'total', 'status', 'state', 'link', 'tanggal', 'nama_toko', 'alasan', 'jumlah', 'kode'];

    /**
     * Label kecil (eyebrow) + teks tombol CTA per kode template. Kode di luar peta
     * memakai fallback generik — template baru tidak wajib daftar di sini.
     *
     * @var array<string, array{label: string, cta?: string}>
     */
    public const META = [
        'welcome' => ['label' => 'Selamat Datang'],
        'verify_email' => ['label' => 'Verifikasi Email', 'cta' => 'Verifikasi Email Saya'],
        'reset_password' => ['label' => 'Atur Ulang Kata Sandi', 'cta' => 'Atur Ulang Kata Sandi'],
        'admin_otp' => ['label' => 'Kode Verifikasi Admin'],
        'order_created' => ['label' => 'Pesanan Dibuat', 'cta' => 'Lihat Detail Pesanan'],
        'payment_verified' => ['label' => 'Pembayaran Diverifikasi', 'cta' => 'Lihat Detail Pesanan'],
        'payment_rejected' => ['label' => 'Pembayaran Ditolak', 'cta' => 'Unggah Ulang Bukti Bayar'],
        'order_status_changed' => ['label' => 'Update Pesanan', 'cta' => 'Lihat Detail Pesanan'],
        'order_completed' => ['label' => 'Pesanan Selesai', 'cta' => 'Lihat Detail Pesanan'],
        'order_hangus' => ['label' => 'Pesanan Hangus'],
        'spammer_blocked' => ['label' => 'Akun Diblokir', 'cta' => 'Login'],
        'crush_deleted' => ['label' => 'Pembersihan Akun', 'cta' => 'Daftar Ulang'],
        'cart_reminder' => ['label' => 'Pengingat Keranjang', 'cta' => 'Lanjutkan Belanja'],
        'coin_earned' => ['label' => 'Koin Masuk', 'cta' => 'Cek Saldo Koin'],
        'coin_expiring' => ['label' => 'Koin Akan Hangus', 'cta' => 'Pakai Koinmu'],
        'voucher_received' => ['label' => 'Voucher Baru', 'cta' => 'Lihat Voucher'],
        'voucher_expiring' => ['label' => 'Voucher Hampir Hangus', 'cta' => 'Pakai Vouchermu'],
        'birthday_reward' => ['label' => 'Hadiah Ulang Tahun', 'cta' => 'Cek Hadiahmu'],
        'referral_reward' => ['label' => 'Bonus Referral', 'cta' => 'Cek Saldo Koin'],
        'referee_reward' => ['label' => 'Bonus Undangan', 'cta' => 'Cek Saldo Koin'],
        'state_warning_h7' => ['label' => 'Peringatan Status Akun', 'cta' => 'Login Sekarang'],
        'state_changed' => ['label' => 'Status Akun Berubah', 'cta' => 'Login ke Akun'],
        'cs_reply' => ['label' => 'Balasan CS', 'cta' => 'Buka Pesan CS'],
        'cs_followup' => ['label' => 'Follow-Up Setelah Pesanan', 'cta' => 'Chat WhatsApp'],
        'admin_payment_notification' => ['label' => 'Notifikasi Admin', 'cta' => 'Verifikasi Bukti Bayar'],
        'user_gift_notification' => ['label' => 'Hadiah Untukmu', 'cta' => 'Buka Hadiahmu'],
    ];

    /**
     * Render template aktif: ganti {{var}} dengan nilai. Null bila template tidak ada/nonaktif.
     *
     * @param  array<string, mixed>  $variables
     * @return array{subject: string, body: string}|null
     */
    public function render(string $code, array $variables): ?array
    {
        $template = EmailTemplate::where('code', $code)->where('is_active', true)->first();

        if (! $template) {
            return null;
        }

        $variables = array_merge([
            'tanggal' => now()->format('d/m/Y'),
            'nama_toko' => (string) config('app.name'),
        ], $variables);

        // Subject = header teks polos → tanpa HTML-escape (tidak boleh tampil
        // `&amp;`). Body = HTML → nilai user di-escape.
        return [
            'subject' => $this->replace($template->subject, $variables, false),
            'body' => $this->replace($template->body, $variables, true),
        ];
    }

    /**
     * Preview/test send (PRD 24.3): render template apa pun (termasuk nonaktif) dengan data contoh.
     *
     * @return array{subject: string, body: string}
     */
    public function renderSample(EmailTemplate $template): array
    {
        return [
            'subject' => $this->replace($template->subject, $this->sampleVariables($template->code), false),
            'body' => $this->replace($template->body, $this->sampleVariables($template->code), true),
        ];
    }

    /**
     * Sampel variabel per-template untuk pratinjau admin. {{link}} TIDAK boleh
     * url('/') — tombol CTA pratinjau selalu mendarat di beranda dan admin
     * mengira link aslinya rusak (umpan pemilik 11 Des). Bentuk sampel meniru
     * tautan asli yang dikirim notifikasi masing-masing.
     *
     * @return array<string, mixed>
     */
    private function sampleVariables(?string $code): array
    {
        $code = (string) $code;
        $links = [
            'verify_email' => url('/verify-email/contoh-tanda-tangan'),
            'reset_password' => route('password.reset', ['token' => 'contoh-token', 'email' => 'customer@example.com']),
            'order_created' => route('orders.show', 'MER-1234'),
            'order_status_changed' => route('orders.show', 'MER-1234'),
            'payment_verified' => route('orders.show', 'MER-1234'),
            'payment_rejected' => route('orders.show', 'MER-1234'),
            'order_completed' => route('orders.show', 'MER-1234'),
            'cart_reminder' => route('cart.index'),
            // Akun & status: arah CTA nyambung konten (umpan pemilik 12 Des) —
            // status/koin → login, akun dihapus → daftar ulang, diblokir → login.
            'state_warning_h7' => route('login'),
            'state_changed' => route('login'),
            'coin_earned' => route('login'),
            // Follow-up after-sales: bermasalah → chat WA langsung (umpan pemilik
            // 12 Des); tanpa masalah → tag sosmed (teks body).
            'cs_followup' => 'https://wa.me/6281234567890',
            'coin_expiring' => route('login'),
            'voucher_received' => route('login'),
            'voucher_expiring' => route('login'),
            'birthday_reward' => route('login'),
            'referral_reward' => route('login'),
            'referee_reward' => route('login'),
            'user_gift_notification' => route('login'),
            'spammer_blocked' => route('login'),
            'crush_deleted' => route('register'),
            // admin_otp: {{link}} berisi KODE, bukan URL — sampelnya angka kode.
            'admin_otp' => '483291',
        ];

        $variables = [
            'nama_user' => 'Nama Pelanggan',
            'email' => 'customer@example.com',
            'no_hp' => '6281234567890',
            'no_order' => 'MER-1234',
            'total' => 'Rp 285.000',
            // Status sampel per template harus NYAMBUNG dengan subjek/isinya
            // (umpan pemilik 12 Des: "pesanan selesai kenapa statusnya Sedang
            // Diproses?") — pratinjau tidak boleh menggabungkan konteks beda.
            'status' => match ($code) {
                'order_created' => 'Menunggu Pembayaran',
                'payment_verified' => 'Pembayaran Diterima',
                'payment_rejected' => 'Ditolak',
                'order_completed' => 'Selesai',
                'order_hangus' => 'Hangus',
                default => 'Sedang Diproses', // order_status_changed: konteks generik
            },
            'state' => 'MVP',
            'link' => $links[$code] ?? url('/'),
            'tanggal' => now()->format('d/m/Y'),
            'nama_toko' => (string) config('app.name'),
            // Alasan tolak wajib diisi admin (validasi required) — sampel meniru
            // isian nyata yang mungkin (umpan pemilik 12 Des).
            'alasan' => 'Nominal transfer tidak sesuai',
            // Kedaluwarsa: nilai koin & kode voucher (umpan pemilik 12 Des —
            // infokan brp banyak yang mau hangus).
            'jumlah' => '1.250 koin',
            'kode' => 'MERC15',
        ];

        // Pratinjau = kenyataan (umpan pemilik 11–12 Des): hanya template PESANAN yang
        // benar2 membawa no/nominal/status — semuanya lain (verifikasi, OTP, reset,
        // koin, voucher, akun, CS) otomatis BERSIH dari data karangan. Daftar
        // eksplisit lebih aman daripada daftar pengecualian: template pustaka baru
        // gak mungkin bocor data pesanan yang gak pernah dikirim pengirimnya.
        $orderVarCodes = ['order_created', 'payment_verified', 'payment_rejected',
            'order_status_changed', 'order_completed', 'order_hangus'];

        if ($code === 'admin_payment_notification') {
            // Notifikasi admin: baris Status kosong — notif baru masuk belum ada
            // status yang berarti (umpan pemilik 12 Des). No. pesanan + nominal tetap.
            unset($variables['status']);
        } elseif ($code === 'cs_followup') {
            unset($variables['total'], $variables['status']);
        } elseif (! in_array($code, $orderVarCodes, true)) {
            unset($variables['no_order'], $variables['total'], $variables['status']);
        }

        return $variables;
    }

    /**
     * PRD 24: saat notifikasi dikirim, cek email_templates dulu — template aktif meng-override default.
     *
     * @param  array<string, mixed>  $variables
     */
    public function override(string $code, array $variables, MailMessage $default): MailMessage
    {
        $rendered = $this->render($code, $variables);

        // Template nonaktif/hilang tidak boleh menggagalkan pengiriman, tetapi juga
        // tidak boleh lewat diam-diam — admin perlu bisa mendeteksi template yang mati.
        if (! $rendered) {
            Log::warning('Email template tidak aktif atau tidak ditemukan; memakai pesan default.', [
                'template_code' => $code,
            ]);
        }

        $message = $rendered
            ? (new MailMessage)
                ->subject($rendered['subject'])
                ->line($rendered['body'])
            : $default;

        if ($rendered && ! empty($default->from)) {
            $message->from($default->from[0], $default->from[1] ?? null);
        }

        // Penanda template untuk email_logs (kill-switch & audit).
        $message->withSymfonyMessage(function ($email) use ($code, $rendered, $variables): void {
            $email->getHeaders()->addTextHeader('X-Mercatoria-Template', $code);

            // Body template = konten; DESAIN diambil dari layout bermerek repo
            // (resources/views/mail/branded.blade.php) — bukan dari isi DB, supaya
            // semua email seragam dan desain bisa diubah lewat kode + test.
            if ($rendered) {
                $html = view('mail.branded', $this->brandedData($code, $rendered, $variables))->render();

                $email->html($html);

                // Plain-text = isi body tanpa tag. Tautan CTA hidup di href tombol
                // (gak kebawa strip_tags) — tempel manual, biar penerima klien
                // teks tetap bisa sampai ke tujuan yang sama dengan klien HTML.
                $link = (string) ($variables['link'] ?? '');
                $plain = $this->plainFromHtml($rendered['body']);
                if (str_starts_with($link, 'http')) {
                    $plain .= "\n\nBuka: ".$link;
                }
                $email->text($plain);
            }
        });

        return $message;
    }

    /**
     * HTML pratinjau utuh yang sama persis dengan yang terkirim — dipakai admin
     * /office/email-templates (Pratinjau + Test) supaya yang dilihat admin = yang
     * diterima customer.
     */
    public function previewHtml(EmailTemplate $template): string
    {
        $rendered = $this->renderSample($template);

        // Sampel body & CTA memakai satu sumber yang sama (sampleVariables).
        $variables = $this->sampleVariables($template->code);

        $variables = array_merge($variables, [
            'tanggal' => now()->format('d/m/Y'),
            'nama_toko' => (string) config('app.name'),
            // Sampel item: order = berGAMBAR + harga; keranjang = gambar TANPA
            // harga (umpan pemilik 12 Des — cukup tahu produknya apa).
            'items' => match (true) {
                in_array($template->code, ['order_created', 'order_status_changed'], true) => [[
                    'name' => 'Nama Produk Contoh',
                    'variant' => 'Varian Contoh',
                    'qty' => 1,
                    'price' => 'Rp 285.000',
                    'image' => asset('logo.png'),
                ]],
                $template->code === 'cart_reminder' => [[
                    'name' => 'Nama Produk Contoh',
                    'variant' => 'Varian Contoh',
                    'qty' => 1,
                    'image' => asset('logo.png'),
                ]],
                default => [],
            },
            'totals' => $template->code === 'order_created' ? [
                ['label' => 'Tanggal Pesanan', 'value' => now()->translatedFormat('d M Y, H:i').' WIB'],
                ['label' => 'Pembayaran', 'value' => 'Full Payment — Transfer BCA'],
                ['label' => 'Subtotal', 'value' => 'Rp 285.000'],
                ['label' => 'Tagihan di Web', 'value' => 'Rp 285.000'],
                ['label' => 'Total', 'value' => 'Rp 285.000'],
            ] : [],
        ]);

        return view('mail.branded', $this->brandedData($template->code, $rendered, $variables))->render();
    }

    /**
     * Pratinjau draf live (subject + body bebas dari editor): layout branded tanpa
     * ringkasan/tabel/CTA — cukup menunjukkan gaya bingkai.
     */
    public function previewSimpleHtml(string $subject, string $body): string
    {
        return view('mail.branded', $this->brandedData('__draft__', [
            'subject' => $subject,
            'body' => $body,
        ], []))->render();
    }

    /**
     * Susun payload view branded: eyebrow + judul (subjek ter-render), body DB
     * sebagai kalimat pembuka, ringkasan otomatis dari variable yang tersedia,
     * tabel produk & total (kalau notifikasi mengirim data terstruktur), dan CTA
     * pill kalau {{link}} benar-benar URL. Umpan pemilik 6 Des — acuan email
     * order profesional (logo tengah, judul tebal, ringkasan, tombol).
     *
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     */
    public function brandedData(string $code, array $rendered, array $variables): array
    {
        $meta = self::META[$code] ?? ['label' => 'Notifikasi'];
        $link = (string) ($variables['link'] ?? '');
        $ctaUrl = str_starts_with($link, 'http') ? $link : '';

        // Kalau tombol CTA mengambil alih tautan, buang penanda tautan di EKOR body
        // ("Lihat: {{link}}" / "{{link}}") supaya tidak dobel — tautan di tengah
        // kalimat (mis. OTP) tetap utuh.
        $body = $rendered['body'];
        if ($ctaUrl !== '') {
            $stripped = preg_replace('/\s*(?:lihat|cek|buka|kunjungi)\s*:?\s*<a[^>]*>.*<\/a>|\s*(?:lihat|cek|buka|kunjungi)\s*:?\s*https?:\/\/\S+|\s*https?:\/\/\S+\s*\.?\s*$/iu', '', trim($body));
            if (is_string($stripped) && $stripped !== '') {
                $body = rtrim($stripped, " \t\n\r");
            }
        }

        $totals = array_values(array_filter($variables['totals'] ?? [], fn ($row) => is_array($row)
            && isset($row['label'], $row['value']) && trim((string) $row['value']) !== ''));

        // Item cukup nama + qty (umpan pemilik 12 Des: keranjang tanpa harga);
        // kolom Harga di layout disembunyikan otomatis bila semua item kosong.
        $items = array_values(array_filter($variables['items'] ?? [], fn ($item) => is_array($item)
            && isset($item['name'], $item['qty'])));
        $items = array_map(fn ($item) => $item + ['price' => ''], $items);

        if ($totals === []) {
            // Ringkasan generik dari variable yang tersedia (tanpa data terstruktur).
            $rows = [];
            foreach ([
                'no_order' => 'No. Pesanan',
                'total' => 'Total',
                'status' => 'Status',
            ] as $key => $label) {
                $value = trim((string) ($variables[$key] ?? ''));
                if ($value !== '') {
                    $rows[] = ['label' => $label, 'value' => $value];
                }
            }
            // Baris tunggal (biasanya cuma Tanggal) lebih baik tanpa kartu.
            if (count($rows) >= 2) {
                $totals = $rows;
            }
        }

        return [
            'contentHtml' => $this->contentToHtml($body),
            'storeName' => (string) config('app.name'),
            'logoUrl' => asset('logo.png'),
            'accentColor' => (string) setting('doc_accent_color', '#202585'),
            'contactEmail' => (string) setting('doc_email_cs', 'cs@mercatoria.id'),
            // Kontak WhatsApp footer email — dari setting wa_admin (format 62xxx), boleh kosong.
            'waContact' => $waContact = (static function (): string {
                $wa = preg_replace('/\D/', '', (string) setting('wa_admin', ''));
                if ($wa === '') {
                    return '';
                }
                if (str_starts_with($wa, '0')) {
                    $wa = '62'.substr($wa, 1);
                }
                if (! str_starts_with($wa, '62') || strlen($wa) < 10) {
                    return ''; // format tak dikenal — jangan tampilkan kacau
                }

                // 6281219683709 → +62 812-1968-3709 (pemenggalan 3-4-4 sisa setelah kode 62)
                return '+'.substr($wa, 0, 2).' '.substr($wa, 2, 3).'-'.substr($wa, 5, 4).'-'.substr($wa, 9);
            })(),
            'waLink' => $waLink = (static function (): string {
                $wa = preg_replace('/\D/', '', (string) setting('wa_admin', ''));
                if ($wa === '') {
                    return '';
                }
                if (str_starts_with($wa, '0')) {
                    $wa = '62'.substr($wa, 1);
                }

                return str_starts_with($wa, '62') && strlen($wa) >= 10 ? 'https://wa.me/'.$wa : '';
            })(),
            // © memakai tahun berdiri toko (2022), bukan tahun berjalan — umpan pemilik 6 Des.
            'year' => '2022',
            'eyebrow' => (string) $meta['label'],
            'headline' => trim($rendered['subject']),
            'items' => $items,
            'totals' => $totals,
            'ctaUrl' => $ctaUrl,
            'ctaLabel' => (string) ($meta['cta'] ?? 'Buka Mercatoria'),
        ];
    }

    /**
     * Body template bisa teks polos (multiline) atau HTML penuh — seragamkan ke HTML.
     */
    private function contentToHtml(string $body): string
    {
        if (str_contains($body, '<')) {
            // Body HTML tetap dibersihkan — template bisa diedit admin, jangan
            // pernah mem-pass-through mentah (XSS). Sanitizer khusus email:
            // clean_html() (HTMLPurifier) merusak tabel & inline style email.
            return clean_email_html($body);
        }

        return nl2br(e($body));
    }

    /**
     * Versi teks polos dari body template — untuk part text/plain.
     */
    private function plainFromHtml(string $html): string
    {
        $html = preg_replace('/<head[\s\S]*?<\/head>/i', '', $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace('/\R{3,}/', "\n\n", $text);

        return trim($text);
    }

    /**
     * @param  array<string, mixed>  $variables
     */
    private function replace(string $text, array $variables, bool $escapeUserInput = true): string
    {
        // Audit ronde 18: body template dari DB adalah HTML — nilai teks-bebas
        // milik user (nama/no HP/email) harus di-escape sebelum disuntik, bila
        // tidak profil berisi `<img src=x onerror=…>` ikut mentah ke email.
        // Variabel lain berasal dari sistem (no_order, total, link dsb.).
        // Subject bukan konteks HTML → tidak di-escape.
        $untrusted = ['nama_user', 'no_hp', 'email'];

        foreach (self::VARIABLES as $var) {
            $value = (string) ($variables[$var] ?? '');

            if ($escapeUserInput && in_array($var, $untrusted, true)) {
                $value = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
            }

            $text = str_replace('{{'.$var.'}}', $value, $text);
        }

        return $text;
    }
}
