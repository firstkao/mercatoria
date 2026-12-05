<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PreorderPage extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'content',
        'meta_description',
        'status',
    ];

    /**
     * Blok utama entri ini. Tiap entri = satu paket banner; konten v3/v2 lama
     * otomatis dipetakan. Null bila konten bukan JSON galeri.
     */
    public function block(): ?array
    {
        return $this->blocks()[0] ?? null;
    }

    /**
     * Blok preorder (v4): tiap banner = satu paket lengkap — banner, periode
     * mulai–selesai, ketentuan bonus, dan tahap minimum pembelian.
     * Konten lama dipetakan: v3 (satu blok) dan v2 (baris foto tanpa bonus).
     *
     * @return list<array<string, mixed>>
     */
    public function blocks(): array
    {
        $decoded = json_decode((string) $this->content, true);

        if (! is_array($decoded)) {
            return [];
        }

        if (($decoded['v'] ?? 0) === 4) {
            return array_values(array_filter(
                (array) ($decoded['blocks'] ?? []),
                fn ($b) => is_array($b)
            ));
        }

        if (($decoded['v'] ?? 0) === 3) {
            return [[
                'banner' => $decoded['banner'] ?? null,
                'start' => $decoded['bonus']['start'] ?? null,
                'end' => $decoded['bonus']['end'] ?? null,
                'bonus' => [
                    'nominal' => (int) ($decoded['bonus']['nominal'] ?? 0),
                    'items' => (int) ($decoded['bonus']['items'] ?? 0),
                ],
                'tiers' => (array) ($decoded['tiers'] ?? []),
            ]];
        }

        if (($decoded['v'] ?? 0) === 2) {
            return [[
                'banner' => null,
                'start' => null,
                'end' => null,
                'bonus' => ['nominal' => 0, 'items' => 0],
                'tiers' => array_map(fn ($row) => [
                    'min' => null,
                    'cols' => (int) ($row['cols'] ?? 1),
                    'items' => array_map(
                        fn ($img) => is_string($img) ? ['img' => $img, 'note' => null] : null,
                        (array) ($row['images'] ?? [])
                    ),
                ], (array) ($decoded['rows'] ?? [])),
            ]];
        }

        return [];
    }

    /**
     * Status blok dihitung dari tanggal berakhirnya (Asia/Jakarta):
     * belum mulai = dijadwalkan, dalam periode = aktif, lewat end = selesai.
     * Blok tanpa tanggal dianggap selalu aktif.
     */
    public static function blockStatus(?string $start, ?string $end): string
    {
        $today = now('Asia/Jakarta')->toDateString();

        if (is_string($end) && $end !== '' && $today > $end) {
            return 'ended';
        }

        if (is_string($start) && $start !== '' && $today < $start) {
            return 'upcoming';
        }

        return 'active';
    }

    /** Status satu blok (array) — pintasan blockStatus untuk blok dari blocks(). */
    public function statusOf(array $block): string
    {
        return self::blockStatus(
            is_string($block['start'] ?? null) ? $block['start'] : null,
            is_string($block['end'] ?? null) ? $block['end'] : null,
        );
    }

    /**
     * Blok yang layak tampil di publik: dalam masa preorder
     * (atau tanpa tanggal). Urutan = urutan submit.
     *
     * @return list<array<string, mixed>>
     */
    public function activeBlocks(): array
    {
        return array_values(array_filter(
            $this->blocks(),
            fn ($b) => $this->statusOf($b) === 'active'
        ));
    }

    /** Halaman layak tampil publik: terbit dan punya blok dalam masa preorder.
     * Konten era GrapesJS (HTML) tanpa blok tetap dianggap hidup (kompatibel lama). */
    public function isLive(): bool
    {
        if ($this->status !== 'publish') {
            return false;
        }

        if ($this->activeBlocks() !== []) {
            return true;
        }

        return is_string($this->content) && str_starts_with(trim($this->content), '<') && $this->content !== '';
    }

    /**
     * Semua path file preorder/* yang dirujuk konten (banner + foto tahap) —
     * dipakai cron anti-orphan: file tak dirujuk siapa pun = sampah.
     *
     * @return list<string>
     */
    public function referencedFiles(): array
    {
        $paths = [];

        foreach ($this->blocks() as $block) {
            if (is_string($block['banner'] ?? null) && str_starts_with((string) $block['banner'], 'preorder/')) {
                $paths[] = (string) $block['banner'];
            }

            foreach ((array) ($block['tiers'] ?? []) as $tier) {
                foreach ((array) ($tier['items'] ?? []) as $item) {
                    $img = is_array($item) ? ($item['img'] ?? null) : null;
                    if (is_string($img) && str_starts_with($img, 'preorder/')) {
                        $paths[] = $img;
                    }
                }
            }
        }

        return array_values(array_unique($paths));
    }
}
