<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Mews\Purifier\Facades\Purifier;

if (! function_exists('safe_redirect_target')) {
    /**
     * Ubah ?redirect= dari tautan menjadi URL absolut yang aman untuk url.intended.
     *
     * Hanya path internal yang diterima: `//evil.com` dan `https://evil.com`
     * ditolak supaya parameter ini tidak bisa dipakai sebagai open redirect.
     * Fragment dibuang karena url.intended disimpan sebagai URL utuh.
     */
    function safe_redirect_target(?string $target): ?string
    {
        $target = trim((string) $target);

        if ($target === '' || ! str_starts_with($target, '/') || str_starts_with($target, '//')) {
            return null;
        }

        return url()->to(explode('#', $target, 2)[0]);
    }
}

if (! function_exists('remember_redirect_target')) {
    /**
     * Simpan tujuan ?redirect= ke url.intended supaya redirect()->intended()
     * membawa pengguna kembali ke halaman asal setelah login atau verifikasi email.
     */
    function remember_redirect_target(Request $request, string $param = 'redirect'): void
    {
        $target = safe_redirect_target($request->query($param));

        if ($target !== null) {
            $request->session()->put('url.intended', $target);
        }
    }
}

if (! function_exists('doc_extract_accent')) {
    /**
     * Ambil warna aksen dominan dari file logo (untuk dokumen: invoice/packing list).
     * Sampel piksel, buang warna netral/hampir transparan, ambil bucket warna paling
     * sering, lalu gelapkan bila terlalu terang agar terbaca sebagai teks.
     * Return null bila GD tidak tersedia / file tidak terbaca / tidak ada warna cocok.
     */
    function doc_extract_accent(string $absolutePath): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $data = @file_get_contents($absolutePath);
        if ($data === false) {
            return null;
        }

        $img = @imagecreatefromstring($data);
        if ($img === false) {
            return null;
        }

        $size = 50;
        $thumb = imagecreatetruecolor($size, $size);
        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
        imagecopyresampled($thumb, $img, 0, 0, 0, 0, $size, $size, imagesx($img), imagesy($img));
        imagedestroy($img);

        $counts = [];
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                $rgba = imagecolorat($thumb, $x, $y);
                if ((($rgba >> 24) & 0xFF) > 120) {
                    continue; // transparan
                }
                $r = ($rgba >> 16) & 0xFF;
                $g = ($rgba >> 8) & 0xFF;
                $b = $rgba & 0xFF;
                $max = max($r, $g, $b);
                $min = min($r, $g, $b);
                $sat = $max > 0 ? ($max - $min) / $max : 0;
                if ($max < 40 || $max > 235 || $sat < 0.25) {
                    continue; // hitam/putih/abu netral
                }
                $key = (int) round($r / 24).'_'.(int) round($g / 24).'_'.(int) round($b / 24);
                $counts[$key] = ($counts[$key] ?? 0) + 1;
            }
        }
        imagedestroy($thumb);

        if ($counts === []) {
            return null;
        }
        arsort($counts);

        [$kr, $kg, $kb] = array_map('intval', explode('_', (string) array_key_first($counts)));
        $r = min(255, $kr * 24 + 12);
        $g = min(255, $kg * 24 + 12);
        $b = min(255, $kb * 24 + 12);

        $lum = 0.299 * $r + 0.587 * $g + 0.114 * $b;
        if ($lum > 140) {
            $f = 110 / max($lum, 1);
            $r = (int) round($r * $f);
            $g = (int) round($g * $f);
            $b = (int) round($b * $f);
        }

        return sprintf('#%02X%02X%02X', $r, $g, $b);
    }
}

if (! function_exists('doc_platform_label')) {
    /**
     * Label tampilan untuk kolom orders.platform di dokumen (packing list).
     * Peta dari setting doc_platform_label format 'kode=Label,kode=Label';
     * kode tak terdaftar tetap tampil pakai ucfirst, bukan kosong.
     */
    function doc_platform_label(string $platform, ?string $courier = null): string
    {
        $platform = trim($platform);

        // Kurir manual bukan marketplace: dokumen harus mencetak nama kurirnya
        // (JNE), bukan "Manual" yang tidak berarti apa-apa bagi gudang.
        if ($platform === \App\Models\Order::PLATFORM_MANUAL) {
            return strtoupper(trim((string) $courier)) ?: 'Kurir';
        }

        if ($platform === '') {
            return '-';
        }

        foreach (explode(',', (string) setting('doc_platform_label', '')) as $pair) {
            if (! str_contains($pair, '=')) {
                continue;
            }
            [$code, $label] = explode('=', $pair, 2);
            if (strcasecmp(trim($code), $platform) === 0) {
                return trim($label);
            }
        }

        return ucfirst($platform);
    }
}

if (! function_exists('doc_accent_from_logo')) {
    /**
     * Warna aksen dokumen mengikuti warna logo (setting doc_logo_path).
     * Fallback Royal (comp) bila belum ada logo / warna tidak terdeteksi.
     */
    function doc_accent_from_logo(): string
    {
        $path = (string) setting('doc_logo_path', '');
        if ($path !== '' && str_starts_with($path, 'documents/')) {
            $absolute = storage_path('app/private/'.$path);
            if (is_file($absolute)) {
                return doc_extract_accent($absolute) ?? '#202585';
            }
        }

        return '#202585';
    }
}

if (! function_exists('setting')) {
    /**
     * Ambil nilai setting dari database (dengan cache) atau fallback ke default.
     */
    function setting(string $key, mixed $default = null): mixed
    {
        try {
            $settings = Cache::remember('app_settings_all', 600, function (): array {
                return Setting::pluck('value', 'key')->all();
            });

            return $settings[$key] ?? $default;
        } catch (Throwable) {
            return $default;
        }
    }
}

if (! function_exists('google_site_verification')) {
    /**
     * Token verifikasi Google Search Console, atau null bila belum diisi.
     *
     * Admin boleh menempel token saja (`vLe_14AL...`) atau baris lengkap dari
     * Search Console (`google-site-verification=vLe_14AL...`); awalan itu dibuang
     * di sini supaya tag yang dirender tidak pernah dobel.
     */
    function google_site_verification(): ?string
    {
        $raw = trim((string) setting('google_site_verification', ''));

        $token = preg_replace('/^\s*google-site-verification\s*=\s*/i', '', $raw);

        return preg_match('/^[A-Za-z0-9_-]{8,120}$/', (string) $token) === 1 ? $token : null;
    }
}

if (! function_exists('csp_nonce')) {
    /**
     * Nonce CSP untuk request berjalan.
     *
     * Belum dipakai di header CSP (script-src masih 'unsafe-inline'), jadi
     * memakai nonce sekarang justru akan MEMATIKAN inline script yang ada.
     * Helper ini disiapkan untuk tahap migrasi: begitu satu area sudah
     * dipindah ke `@vite`/blok ber-nonce, cukup daftarkan nonce-nya ke CSP.
     * Selama itu, nilainya hanya ditempel sebagai atribut yang diabaikan browser.
     */
    function csp_nonce(): string
    {
        if (app()->bound('csp.nonce')) {
            return (string) app()->make('csp.nonce');
        }

        return '';
    }
}

if (! function_exists('social_link')) {
    /**
     * Tautan sosmed/marketplace dari setting, atau null bila belum diisi.
     *
     * Semua key sosmed default-nya "#", yang kalau dirender apa adanya jadi
     * tautan mati (klik = lompat ke atas halaman). Pemanggil cukup menyembunyikan
     * ikonnya saat null.
     */
    function social_link(string $key): ?string
    {
        $url = trim((string) setting($key, ''));

        return in_array($url, ['', '#'], true) ? null : $url;
    }
}

if (! function_exists('wa_number')) {
    /**
     * Nomor WhatsApp admin ternormalisasi (62xxx, tanpa spasi/tanda baca).
     * Sumber tunggal: setting `wa_admin`. String kosong = tombol WA disembunyikan.
     */
    function wa_number(): string
    {
        $digits = preg_replace('/\D/', '', (string) setting('wa_admin', ''));

        if ($digits === '') {
            return '';
        }

        return str_starts_with($digits, '0') ? '62'.substr($digits, 1) : $digits;
    }
}

if (! function_exists('wa_link')) {
    /**
     * Tautan chat WhatsApp admin, opsional dengan pesan terisi otomatis.
     *
     * Memakai nomor `wa_admin` karena itulah nomor yang dipakai tombol WA
     * mengapung. `url_whatsapp` hanya dipakai bila benar-benar berisi URL
     * (default-nya "#", yang dulu menghasilkan tautan rusak `#?text=...`).
     */
    function wa_link(?string $message = null): ?string
    {
        $number = wa_number();
        $url = $number !== '' ? 'https://wa.me/'.$number : (string) setting('url_whatsapp', '');

        if ($url === '' || $url === '#') {
            return null;
        }

        if ($message === null || $message === '') {
            return $url;
        }

        return $url.(str_contains($url, '?') ? '&' : '?').'text='.rawurlencode($message);
    }
}

if (! function_exists('rmb_rate')) {
    /**
     * Kurs RMB → IDR dari setting rate_rmb_idr (default 3000).
     */
    function rmb_rate(): float
    {
        return (float) setting('rate_rmb_idr', 3000);
    }
}

if (! function_exists('format_rp')) {
    /**
     * Format angka ke Rupiah (contoh: Rp255.000).
     */
    function format_rp(float|int|string $amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }
}

if (! function_exists('format_rmb')) {
    /**
     * Format angka RMB apa adanya: angka bulat tampil tanpa desimal (45.00 → 45),
     * desimal tampil tanpa trailing zero (45.50 → 45.5, 45.55 → 45.55).
     * Sesuai keputusan pemilik: yang di-input itulah yang tampil balik.
     */
    function format_rmb(float|int|string|null $amount): string
    {
        $value = (float) $amount;
        if ($value == (int) $value) {
            return (string) (int) $value;
        }

        // Desimal: buang nol di belakang (45.50 → 45.5), maksimal 2 angka di belakang koma.
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}

if (! function_exists('clean_html')) {
    /**
     * Sanitasi HTML konten admin (CMS/preorder/email) — hilangkan script & atribut berbahaya (XSS).
     *
     * Profile 'preorder' (Page Builder) mempertahankan <style> karena CSS grid blok
     * di-generate editor. Tag style diekstrak, dibersihkan manual, lalu ditempel balik —
     * HTMLPurifier sendiri selalu membuang <style>.
     */
    function clean_html(?string $html, string $profile = 'default'): string
    {
        $html = preg_replace('~<script\b[^>]*>.*?</script>~is', '', (string) $html);

        if ($profile === 'default') {
            try {
                return (string) Purifier::clean($html);
            } catch (Throwable $e) {
                report($e);

                return e($html);
            }
        }

        // <style> diekstrak dulu; HTMLPurifier selalu membuang tag style.
        preg_match_all('~<style\b[^>]*>(.*?)</style>~is', $html, $matches);
        $css = sanitize_css(implode("\n", $matches[1] ?? []));

        $body = preg_replace('~<style\b[^>]*>.*?</style>~is', '', $html);

        // HTMLPurifier tidak mengenal CSS modern (grid/flex) dan melempar warning
        // yang berubah jadi ErrorException. Atribut style inline dibuang; CSS
        // Page Builder tetap utuh karena disimpan di blok <style> di atas.
        $body = preg_replace('~\sstyle\s*=\s*"[^"]*"~i', '', (string) $body);
        $body = preg_replace("~\sstyle\s*=\s*'[^']*'~i", '', (string) $body);

        try {
            $body = (string) Purifier::clean((string) $body, $profile);
        } catch (Throwable $e) {
            report($e);
            $body = e((string) $body);
        }

        return $css === '' ? $body : $body.'<style data-cms-editor-style>'.$css.'</style>';
    }
}

if (! function_exists('clean_email_html')) {
    /**
     * Sanitasi khusus body template email. HTMLPurifier (clean_html) terlalu galak
     * untuk email: membuang cellpadding/cellspacing/role, margin, line-height, dan
     * letter-spacing — padahal itu tulang punggung layout email-safe (tabel +
     * inline style). Sanitizer ini membuang vektor berbahaya saja (script, handler
     * on*, URI javascript:) dan membiarkan HTML email utuh.
     */
    function clean_email_html(?string $html): string
    {
        $html = (string) $html;

        // <script> utuh beserta isinya.
        $html = preg_replace('~<script\b[^>]*>.*?</script>~is', '', $html);
        $html = preg_replace('~<script\b[^>]*/?>~i', '', $html);

        // Handler event (onclick, onerror, onload, ...).
        $html = preg_replace('~\s+on\w+\s*=\s*"[^"]*"~i', '', $html);
        $html = preg_replace("~\s+on\w+\s*=\s*'[^']*'~i", '', $html);
        $html = preg_replace('~\s+on\w+\s*=\s*[^\s>]+~i', '', $html);

        // URI berbahaya di href/src/style.
        $html = preg_replace('~(href|src)\s*=\s*("|\')\s*(javascript|vbscript|data)\s*:[^"\']*\2~i', '$1="#"', $html);
        $html = preg_replace('~(href|src)\s*=\s*(javascript|vbscript)\s*:[^\s>]+~i', '$1="#"', $html);

        return trim($html);
    }
}

if (! function_exists('sanitize_css')) {
    /** Bersihkan CSS dari vektor berbahaya sebelum disimpan bersama konten. */
    function sanitize_css(string $css): string
    {
        $css = preg_replace('~@import[^;]*;~i', '', $css);
        $css = preg_replace('~expression\s*\(~i', '', $css);
        $css = preg_replace('~javascript\s*:~i', '', $css);
        $css = preg_replace('~behavior\s*:~i', '', $css);
        $css = str_replace(['</style', '<script'], '', $css);

        return trim((string) $css);
    }
}

if (! function_exists('order_status_label')) {
    /**
     * Label tampilan status order (config/order_statuses.php — satu sumber).
     */
    function order_status_label(string $status): string
    {
        return config('order_statuses.'.$status.'.label') ?? ucwords(str_replace('_', ' ', $status));
    }
}

if (! function_exists('order_status_color')) {
    /**
     * Kelas warna badge status order (config/order_statuses.php — satu sumber).
     */
    function order_status_color(string $status): string
    {
        return config('order_statuses.'.$status.'.color') ?? 'bg-paper text-ink/70';
    }
}

if (! function_exists('get_real_ip')) {
    /**
     * IP asli client (PRD 8.7), anti-spoof (audit 2026-12-03).
     *
     * X-Forwarded-For / X-Real-IP adalah header yang DIKONTROL KLIEN — mempercayainya
     * tanpa syarat membuat ban IP (SpammerIp), verifikasi crawler, dan log audit
     * bisa dipalsukan dengan satu header. Karena itu:
     *
     * 1. REMOTE_ADDR publik (bukan private/reserved) = koneksi LANGSUNG → dipakai
     *    langsung; header XFF diabaikan (tidak bisa dipalsukan).
     * 2. REMOTE_ADDR private/loopback = request datang lewat reverse proxy → barulah
     *    header XFF → X-Real-IP dipercaya (ambil kandidat publik pertama).
     *
     * Konsekuensi deployment (lihat doc/OPS-DEPLOY): nginx wajib menimpa XFF
     * (`proxy_set_header X-Forwarded-For $remote_addr;` — overwrite, bukan
     * $proxy_add_x_forwarded_for), jika tidak header palsu klien ikut tersimpan.
     */
    function get_real_ip(?Request $request = null): ?string
    {
        $request ??= request();

        $isPublic = fn (string $ip): bool => $ip !== ''
            && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;

        $remote = trim((string) $request->server('REMOTE_ADDR', ''));

        // Koneksi langsung dari IP publik: satu-satunya IP yang bisa dipercaya.
        if ($remote !== '' && $isPublic($remote)) {
            return $remote;
        }

        // Behind proxy: baru header dipercaya (bisa berupa daftar di XFF).
        foreach ([
            (string) $request->server('HTTP_X_FORWARDED_FOR', ''),
            (string) $request->server('HTTP_X_REAL_IP', ''),
        ] as $candidates) {
            foreach (explode(',', $candidates) as $candidate) {
                $ip = trim($candidate);

                if ($isPublic($ip)) {
                    return $ip;
                }
            }
        }

        return null;
    }
}

if (! function_exists('ip_in_cidr')) {
    /**
     * Cek IP dalam range CIDR (PRD 8.9) — IPv4 & IPv6.
     */
    function ip_in_cidr(string $ip, string $cidr): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            throw new InvalidArgumentException("IP tidak valid: {$ip}");
        }

        [$subnet, $bits] = array_pad(explode('/', $cidr, 2), 2, null);

        if ($bits === null || ! is_numeric($bits) || filter_var($subnet, FILTER_VALIDATE_IP) === false) {
            throw new InvalidArgumentException("CIDR tidak valid: {$cidr}");
        }

        $bits = (int) $bits;
        $ipBin = @inet_pton($ip);
        $subnetBin = @inet_pton($subnet);

        if ($ipBin === false || $subnetBin === false || strlen($ipBin) !== strlen($subnetBin)) {
            return false;
        }

        $maxBits = strlen($ipBin) * 8;
        if ($bits < 0 || $bits > $maxBits) {
            throw new InvalidArgumentException("CIDR tidak valid: {$cidr}");
        }

        $fullBytes = intdiv($bits, 8);
        $remaining = $bits % 8;

        if ($fullBytes > 0 && substr($ipBin, 0, $fullBytes) !== substr($subnetBin, 0, $fullBytes)) {
            return false;
        }

        if ($remaining === 0) {
            return true;
        }

        $mask = 0xFF << (8 - $remaining) & 0xFF;

        return (ord($ipBin[$fullBytes]) & $mask) === (ord($subnetBin[$fullBytes]) & $mask);
    }
}

if (! function_exists('normalize_phone')) {
    /**
     * Seragamkan nomor telepon ke format 62xxx.
     */
    function normalize_phone(string $phone): string
    {
        $phone = preg_replace('/[\s\-\.()+]/', '', $phone) ?? '';

        if (str_starts_with($phone, '62')) {
            return $phone;
        }

        if (str_starts_with($phone, '0')) {
            return '62'.substr($phone, 1);
        }

        return $phone;
    }
}

if (! function_exists('generate_referral_code')) {
    /**
     * Kode referral unik per user, format MER-REF-XXXX (Design Spec Bab 3).
     */
    function generate_referral_code(): string
    {
        do {
            $code = 'MER-REF-'.str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        } while (User::where('referral_code', $code)->exists());

        return $code;
    }
}

if (! function_exists('generate_order_number')) {
    /**
     * Nomor order format MER-{4+ digit}, urut global monoton (PRD 17.8 revisi).
     * Counter disimpan di tabel order_sequences supaya tidak reset harian dan tidak
     * bentrok saat dua checkout berjalan bersamaan.
     */
    function generate_order_number(): string
    {
        $number = DB::transaction(function (): int {
            // Bootstrap test; prod wajib dari seeder (OrderSequenceSeeder).
            DB::table('order_sequences')->insertOrIgnore([
                'key' => 'order',
                'last_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $current = (int) DB::table('order_sequences')
                ->where('key', 'order')
                ->lockForUpdate()
                ->value('last_number');

            DB::table('order_sequences')
                ->where('key', 'order')
                ->update(['last_number' => $current + 1, 'updated_at' => now()]);

            return $current + 1;
        });

        return 'MER-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }
}

if (! function_exists('prose_heading_levels')) {
    /**
     * Halaman CMS menyimpan sub-judul sebagai <h3> tanpa <h2>, sehingga struktur
     * dokumen melompat h1 → h3 (gagal aturan heading berurutan & pembaca layar).
     * Kalau konten tidak punya <h2> sama sekali, sub-judul dinaikkan satu tingkat.
     *
     * Dijalankan SETELAH faq_to_details supaya <h4 class="faq-q"> sudah menjelma
     * <details> dan tidak ikut tergeser.
     */
    function prose_heading_levels(?string $html): string
    {
        $html = (string) $html;

        if ($html === '' || stripos($html, '<h2') !== false) {
            return $html;
        }

        $html = preg_replace('/<h3\b/i', '<h2', $html) ?? $html;
        $html = preg_replace('/<\/h3>/i', '</h2>', $html) ?? $html;
        $html = preg_replace('/<h4\b/i', '<h3', $html) ?? $html;

        return preg_replace('/<\/h4>/i', '</h3>', $html) ?? $html;
    }
}

if (! function_exists('faq_to_details')) {
    /**
     * Ubah blok Q&A dari editor halaman CMS menjadi accordion <details>.
     *
     * Format tersimpan: <h4 class="faq-q">Pertanyaan</h4> diikuti node jawaban
     * sampai faq-q berikutnya atau akhir konten. Konten di luar blok Q&A tidak
     * disentuh — halaman tanpa blok Q&A lolos tanpa proses DOM.
     */
    function faq_to_details(?string $html): string
    {
        $html = (string) $html;

        if ($html === '' || ! str_contains($html, 'faq-q')) {
            return $html;
        }

        libxml_use_internal_errors(true);
        $doc = new DOMDocument;
        $doc->loadHTML('<?xml encoding="utf-8" ?><div id="faq-wrap">'.$html.'</div>');
        libxml_clear_errors();

        $wrap = $doc->getElementById('faq-wrap');
        if (! $wrap) {
            return $html;
        }

        $details = null;
        $answer = null;
        $changed = false;

        foreach (iterator_to_array($wrap->childNodes) as $node) {
            $isQuestion = $node instanceof DOMElement
                && $node->tagName === 'h4'
                && str_contains(' '.$node->getAttribute('class').' ', ' faq-q ');

            if ($isQuestion) {
                if ($details instanceof DOMElement) {
                    $wrap->insertBefore($details, $node);
                }

                $details = $doc->createElement('details');
                $details->setAttribute('class', 'faq-item');

                $summary = $doc->createElement('summary');
                foreach (iterator_to_array($node->childNodes) as $child) {
                    $summary->appendChild($child->cloneNode(true));
                }
                $details->appendChild($summary);

                $answer = $doc->createElement('div');
                $answer->setAttribute('class', 'faq-a');
                $details->appendChild($answer);

                $wrap->removeChild($node);
                $changed = true;

                continue;
            }

            if ($details instanceof DOMElement && $answer instanceof DOMElement) {
                $answer->appendChild($node->cloneNode(true));
                $wrap->removeChild($node);
            }
        }

        if ($details instanceof DOMElement) {
            $wrap->appendChild($details);
        }

        if (! $changed) {
            return $html;
        }

        $inner = '';
        foreach ($wrap->childNodes as $node) {
            $inner .= $doc->saveHTML($node);
        }

        return $inner;
    }
}
