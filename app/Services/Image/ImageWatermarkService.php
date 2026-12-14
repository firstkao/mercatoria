<?php

namespace App\Services\Image;

use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class ImageWatermarkService
{
    public const MAX_DIMENSION = 2000;

    public const WEBP_QUALITY = 80;

    /**
     * Font TTF untuk watermark. Intervention v4 tidak lagi fallback ke font bawaan
     * GD tanpa file — tanpa ini teks tidak digambar sama sekali.
     * DejaVu Sans (lisensi bebas, ikut repo).
     */
    public const FONT_PATH = __DIR__.'/../../../resources/fonts/DejaVuSans.ttf';

    /**
     * PRD 8.10: master privat + versi publik ber-watermark. Pipeline penyimpanan:
     * resize maks 2000px (jaga aspect, tanpa upscale) → encode WebP quality 80.
     * File lama (jpg/png) tetap utuh — hanya upload baru yang masuk pipeline ini.
     */
    public function watermark(string $sourcePath, string $relativeTarget): string
    {
        if (! extension_loaded('gd')) {
            throw new \RuntimeException('GD not installed - ekstensi GD PHP tidak aktif, gambar tidak bisa diproses.');
        }

        $target = str_replace('\\', '/', $relativeTarget);
        $target = preg_replace('/\.[^.]+$/', '.webp', $target);

        // Intervention v4: konstraktor dengan instance driver (static ::gd() sudah tidak ada).
        $manager = new ImageManager(new Driver);
        // Lebar maks 2000px saja — gambar "panjang" (deskripsi) tetap tinggi,
        // tidak di-runtuhkan oleh batas tinggi.
        $image = $manager->decode($sourcePath)->scaleDown(width: self::MAX_DIMENSION);

        // Master privat (originals/) — resize + WebP, tanpa watermark.
        $originalDir = storage_path('app/private/originals/'.dirname($target));
        $this->ensureDir($originalDir);
        $image->save(storage_path('app/private/originals/'.$target), quality: self::WEBP_QUALITY);

        // Versi tayang (app/private/) — resize + WebP (+ watermark bila aktif).
        if ((bool) setting('image_watermark_enabled', true)) {
            $this->applyWatermark(
                $image,
                (string) setting('watermark_text', 'MERCATORIA · mercatoria.id'),
                (string) setting('watermark_pattern', 'diagonal_tiled'),
                (float) setting('image_watermark_opacity', 25) / 100
            );
        }

        $destDir = storage_path('app/private/'.dirname($target));
        $this->ensureDir($destDir);
        $image->save(storage_path('app/private/'.$target), quality: self::WEBP_QUALITY);

        return $target;
    }

    private function applyWatermark($image, string $text, string $pattern, float $opacity): void
    {
        $w = $image->width();
        $h = $image->height();

        match ($pattern) {
            'center' => $this->drawText($image, $text, (int) ($w / 2), (int) ($h / 2), $opacity, 0),
            'bottom_right' => $this->drawText($image, $text, $w - 40, $h - 40, $opacity, 0),
            'corner_4' => $this->drawCorners($image, $text, $w, $h, $opacity),
            default => $this->drawDiagonalTiled($image, $text, $w, $h, $opacity),
        };
    }

    private function drawDiagonalTiled($image, string $text, int $w, int $h, float $opacity): void
    {
        $step = 220;

        for ($y = -$h; $y <= $h * 2; $y += $step) {
            for ($x = -$h; $x <= $w + $h; $x += $step) {
                $this->drawText($image, $text, $x, $y, $opacity, -30);
            }
        }
    }

    private function drawCorners($image, string $text, int $w, int $h, float $opacity): void
    {
        $m = 40;

        $this->drawText($image, $text, $m, $m, $opacity, 0);
        $this->drawText($image, $text, $w - $m, $m, $opacity, 0);
        $this->drawText($image, $text, $m, $h - $m, $opacity, 0);
        $this->drawText($image, $text, $w - $m, $h - $m, $opacity, 0);
    }

    private function drawText($image, string $text, int $x, int $y, float $opacity, int $angle): void
    {
        // Intervention v4: align(h, v) menggantikan align()+valign terpisah.
        $image->text($text, $x, $y, function ($font) use ($opacity, $angle): void {
            $font->filename(self::FONT_PATH);
            $font->size(24);
            $font->color('rgba(255, 255, 255, '.$opacity.')');
            $font->align('center', 'center'); // v4: enum 9 titik, vertical 'middle' = 'center'
            $font->angle($angle);
        });
    }

    private function ensureDir(string $dir): void
    {
        if (! is_dir($dir) && ! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
            throw new \RuntimeException("permission denied - tidak bisa membuat folder {$dir}.");
        }
    }
}
