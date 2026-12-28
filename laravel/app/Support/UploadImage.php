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
    public static function store(UploadedFile $file, string $prefix): ?string
    {
        $dir = storage_path('app/sekolah_media');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $source = @imagecreatefromstring(file_get_contents($file->getRealPath()));
        if ($source === false) {
            return null;
        }

        $w = imagesx($source);
        $h = imagesy($source);
        $target = imagecreatetruecolor($w, $h);
        // latar putih agar alpha PNG tidak menjadi hitam
        imagefilledrectangle($target, 0, 0, $w, $h, imagecolorallocate($target, 255, 255, 255));
        imagecopy($target, $source, 0, 0, 0, 0, $w, $h);

        $name = $prefix . '_' . Str::random(8) . '.webp';
        $path = $dir . '/' . $name;
        if (! @imagewebp($target, $path, 85)) {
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
