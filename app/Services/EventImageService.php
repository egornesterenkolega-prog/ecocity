<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/** Изображения мероприятий: только GD. Исходный файл не сохраняется, имя файла пользователя не используется. */
class EventImageService
{
    private const DISK = 'public';

    private const SIZES = ['thumb' => [400, 225], 'full' => [1200, 675]];

    /** @return string базовое имя (uuid) */
    public function store(UploadedFile $file): string
    {
        $src = $this->load($file->getRealPath());
        $base = (string) Str::uuid();
        try {
            foreach (self::SIZES as $suffix => [$w, $h]) {
                $img = $this->cropResize($src, $w, $h);
                ob_start();
                imagewebp($img, null, 82);
                $bin = (string) ob_get_clean();
                imagedestroy($img);
                Storage::disk(self::DISK)->put("events/{$base}-{$suffix}.webp", $bin);
            }
        } finally {
            imagedestroy($src);
        }

        return $base;
    }

    public function delete(?string $base): void
    {
        if (! $base) {
            return;
        }
        foreach (array_keys(self::SIZES) as $suffix) {
            Storage::disk(self::DISK)->delete("events/{$base}-{$suffix}.webp");
        }
    }

    private function load(string $path): \GdImage
    {
        $info = getimagesize($path);
        $img = match ($info[2] ?? null) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($path),
            IMAGETYPE_PNG => imagecreatefrompng($path),
            IMAGETYPE_WEBP => imagecreatefromwebp($path),
            default => false,
        };
        if ($img === false) {
            throw new RuntimeException('Unsupported image');
        }

        return $img;
    }

    /** Обрезка по центру до соотношения 16:9 и масштабирование. */
    private function cropResize(\GdImage $src, int $w, int $h): \GdImage
    {
        $sw = imagesx($src);
        $sh = imagesy($src);
        $targetRatio = $w / $h;
        if ($sw / $sh > $targetRatio) {
            $cw = (int) round($sh * $targetRatio);
            $ch = $sh;
        } else {
            $cw = $sw;
            $ch = (int) round($sw / $targetRatio);
        }
        $cx = intdiv($sw - $cw, 2);
        $cy = intdiv($sh - $ch, 2);

        $dst = imagecreatetruecolor($w, $h);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, $cx, $cy, $w, $h, $cw, $ch);

        return $dst;
    }
}
