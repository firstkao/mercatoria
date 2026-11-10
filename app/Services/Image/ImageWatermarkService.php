<?php

namespace App\Services\Image;

use Intervention\Image\ImageManager;

class ImageWatermarkService
{
    public const MAX_DIMENSION = 2000;

    public const WEBP_QUALITY = 80;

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

        $manager = ImageManager::gd();
        // Lebar maks 2000px saja — gambar "panjang" (deskripsi) tetap tinggi,
        // tidak di-runtuhkan oleh batas tinggi.
        $image = $manager->read($sourcePath)->scaleDown(width: self::MAX_DIMENSION);

        // Master privat (originals/) — resize + WebP, tanpa watermark.
        $originalDir = storage_path('app/private/originals/'.dirname($target));
        $this->ensureDir($originalDir);
        $image->save(storage_path('app/private/originals/'.$target), quality: self::WEBP_QUALITY);

        // Versi tayang (app/private/) — resize + WebP (+ watermark bila aktif).
        if ((bool) setting('image_watermark_enabled', true)) {
            $image->text(
                (string) config('mercatoria.image_protection.watermark_text', 'MERCATORIA · mercatoria.id'),
                (int) ($image->width() / 2),
                (int) ($image->height() / 2),
                function ($font) {
                    $font->size(24);
                    $font->color('rgba(255, 255, 255, '.(float) setting('image_watermark_opacity', 25) / 100 .')');
                    $font->align('center');
                    $font->valign('middle');
                    $font->angle(-30);
                }
            );
        }

        $destDir = storage_path('app/private/'.dirname($target));
        $this->ensureDir($destDir);
        $image->save(storage_path('app/private/'.$target), quality: self::WEBP_QUALITY);

        return $target;
    }

    private function ensureDir(string $dir): void
    {
        if (! is_dir($dir) && ! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
            throw new \RuntimeException("permission denied - tidak bisa membuat folder {$dir}.");
        }
    }
}
