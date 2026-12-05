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
    public const VARIABLES = ['nama_user', 'email', 'no_hp', 'no_order', 'total', 'status', 'state', 'link', 'tanggal', 'nama_toko'];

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

        return [
            'subject' => $this->replace($template->subject, $variables),
            'body' => $this->replace($template->body, $variables),
        ];
    }

    /**
     * Preview/test send (PRD 24.3): render template apa pun (termasuk nonaktif) dengan data contoh.
     *
     * @return array{subject: string, body: string}
     */
    public function renderSample(EmailTemplate $template): array
    {
        $variables = [
            'nama_user' => 'Nama Pelanggan',
            'email' => 'customer@example.com',
            'no_hp' => '6281234567890',
            'no_order' => 'MER-XXXX-0001',
            'total' => 'Rp 285.000',
            'status' => 'Sedang Diproses',
            'state' => 'MVP',
            'link' => url('/'),
            'tanggal' => now()->format('d/m/Y'),
            'nama_toko' => (string) config('app.name'),
        ];

        return [
            'subject' => $this->replace($template->subject, $variables),
            'body' => $this->replace($template->body, $variables),
        ];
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
        $message->withSymfonyMessage(function ($email) use ($code, $rendered): void {
            $email->getHeaders()->addTextHeader('X-Mercatoria-Template', $code);

            // Body template = konten; DESAIN diambil dari layout bermerek repo
            // (resources/views/mail/branded.blade.php) — bukan dari isi DB, supaya
            // semua email seragam dan desain bisa diubah lewat kode + test.
            if ($rendered) {
                $html = view('mail.branded', [
                    'contentHtml' => $this->contentToHtml($rendered['body']),
                    'storeName' => (string) config('app.name'),
                    'logoUrl' => asset('logo.png'),
                    'accentColor' => (string) setting('doc_accent_color', '#202585'),
                    'contactEmail' => (string) setting('doc_email_cs', 'info@mercatoria.id'),
                    'year' => now()->format('Y'),
                ])->render();

                $email->html($html);
                $email->text($this->plainFromHtml($rendered['body']));
            }
        });

        return $message;
    }

    /**
     * Body template bisa teks polos (multiline) atau HTML penuh — seragamkan ke HTML.
     */
    private function contentToHtml(string $body): string
    {
        if (str_contains($body, '<')) {
            return $body;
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
    private function replace(string $text, array $variables): string
    {
        foreach (self::VARIABLES as $var) {
            $text = str_replace('{{'.$var.'}}', (string) ($variables[$var] ?? ''), $text);
        }

        return $text;
    }
}
