<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Simpan file gambar yang diupload sebagai WebP (kualitas 85).
 * Semua gambar yang "disave" melalui helper ini otomatis berupa WebP.
 *
 * Mengembalikan path relatif dari root project, mis. "storage/app/sekolah_media/icon_x.webp".
 */
class UploadImage
{
    public static function store(
        UploadedFile $file,
        string $prefix,
        string $directory = 'sekolah_media',
        ?int $maxDimension = null,
        float $cropX = 0.5,
        float $cropY = 0.5,
        bool $cropToSquare = false
    ): ?string
    {
        if (! preg_match('/^[A-Za-z0-9_-]+$/', $directory)) {
            throw new \InvalidArgumentException('Direktori upload gambar tidak valid.');
        }
        if ($maxDimension !== null && $maxDimension < 1) {
            throw new \InvalidArgumentException('Ukuran maksimum gambar tidak valid.');
        }

        $dir = storage_path('app/' . $directory);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $imageInfo = @getimagesize($file->getRealPath());
        if ($imageInfo === false || ($maxDimension !== null && $imageInfo[0] * $imageInfo[1] > 20000000)) {
            return null;
        }

        $source = @imagecreatefromstring(file_get_contents($file->getRealPath()));
        if ($source === false) {
            return null;
        }

        $w = imagesx($source);
        $h = imagesy($source);
        $scale = $maxDimension === null ? 1 : min(1, $maxDimension / max($w, $h));
        $targetWidth = max(1, (int) round($w * $scale));
        $targetHeight = max(1, (int) round($h * $scale));
        $sourceX = 0;
        $sourceY = 0;
        $sourceWidth = $w;
        $sourceHeight = $h;
        if ($cropToSquare && $maxDimension !== null) {
            $cropX = min(1, max(0, $cropX));
            $cropY = min(1, max(0, $cropY));
            $scale = max($maxDimension / $w, $maxDimension / $h);
            $sourceSize = min($w, $h);
            $overflowX = max(0, $w - $sourceSize);
            $overflowY = max(0, $h - $sourceSize);
            $sourceX = (int) round($overflowX * $cropX);
            $sourceY = (int) round($overflowY * $cropY);
            $sourceWidth = $sourceSize;
            $sourceHeight = $sourceSize;
            $targetWidth = $targetHeight = $maxDimension;
        }
        $target = imagecreatetruecolor($targetWidth, $targetHeight);
        // latar putih agar alpha PNG tidak menjadi hitam
        imagefilledrectangle($target, 0, 0, $targetWidth, $targetHeight, imagecolorallocate($target, 255, 255, 255));
        imagecopyresampled(
            $target,
            $source,
            0,
            0,
            $sourceX,
            $sourceY,
            $targetWidth,
            $targetHeight,
            $sourceWidth,
            $sourceHeight
        );

        $name = $prefix . '_' . Str::random(8) . '.webp';
        $path = $dir . '/' . $name;
        if (! @imagewebp($target, $path, 85)) {
            imagedestroy($target);
            imagedestroy($source);
            return null;
        }

        imagedestroy($target);
        imagedestroy($source);

        // path relatif dari root project, mis. "storage/app/sekolah_media/icon_x.webp"
        $relative = str_replace(base_path() . DIRECTORY_SEPARATOR, '', $path);
        $relative = str_replace('\\', '/', $relative);
        return $relative;
    }
}
