<?php

namespace App\Notifications;

use App\Services\Mail\EmailTemplateService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GameUpdateNotification extends Notification
{
    /** Kode template email (konsistensi email_logs.template_code). */
    public string $emailTemplateCode = 'game_update';

    use Queueable;

    /**
     * @param  string  $gameName  nama game yang diupdate
     * @param  string  $gameUrl  URL halaman game (CTA)
     * @param  array<int, array{name: string, image_url: ?string, price_idr: float}>  $products
     *                                                                                           produk baru minggu ini — dipasang sebagai grid HTML di {{produk_grid}}
     */
    public function __construct(
        public string $gameName,
        public string $gameUrl,
        public array $products,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $default = (new MailMessage)
            ->from((string) setting('email_notification', 'info@mercatoria.id'), 'Mercatoria')
            ->subject('Update Koleksi '.$this->gameName.' di Mercatoria')
            ->line($this->gameName.' dapat tambahan koleksi baru minggu ini ('.count($this->products).' produk).')
            ->line($this->gridHtml())
            ->action('Lihat Semua '.$this->gameName, $this->gameUrl);

        // Template aktif meng-override default (pola PRD 24).
        return app(EmailTemplateService::class)->override('game_update', [
            'nama_user' => (string) ($notifiable->name ?? ''),
            'email' => (string) ($notifiable->email ?? ''),
            'no_hp' => (string) ($notifiable->no_hp ?? ''),
            'nama_game' => $this->gameName,
            'produk_grid' => $this->gridHtml(),
            'link' => $this->gameUrl,
        ], $default);
    }

    /**
     * Grid produk email-safe: table 2 kolom (klien email gak paham CSS grid),
     * foto + nama + harga final (PRD 47.11 — harga yang dilihat customer).
     * Kisi ini dititipkan sebagai SATU variabel {{produk_grid}} di template —
     * teks pembuka tetap bisa diedit admin di editor template.
     */
    private function gridHtml(): string
    {
        $cells = '';
        foreach ($this->products as $product) {
            $image = $product['image_url'] !== null
                ? '<img src="'.htmlspecialchars($product['image_url'], ENT_QUOTES, 'UTF-8').'" alt="'.htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8').'" width="130" style="display:block;width:130px;border-radius:8px;border:1px solid #E1E4E8;">'
                : '<div style="width:130px;height:130px;border-radius:8px;border:1px solid #E1E4E8;background:#F9FAFB;">&nbsp;</div>';

            $cells .= '<td style="padding:8px 10px;text-align:center;vertical-align:top;width:50%;">'
                .$image
                .'<p style="margin:8px 0 2px;font-size:12px;line-height:1.5;color:#26222f;font-weight:600;">'.htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8').'</p>'
                .'<p style="margin:0;font-size:12px;color:#555;">'.format_rp($product['price_idr']).'</p>'
                .'</td>';
        }

        // 2 produk per baris; baris terakhir ganjil ditutup sel kosong.
        $rows = '';
        foreach (array_chunk($cells, 2) as $chunk) {
            $rows .= '<tr>'.implode('', $chunk).str_repeat('<td style="width:50%;">&nbsp;</td>', 2 - count($chunk)).'</tr>';
        }

        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0">'.$rows.'</table>';
    }
}
