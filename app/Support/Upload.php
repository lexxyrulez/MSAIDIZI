<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Files go to the private disk; nothing uploaded is reachable by its address.
 */
class Upload
{
    /**
     * Phones take large photos. Shrink them so the list opens quickly on mobile data.
     */
    public static function photo(UploadedFile $file): string
    {
        $path = 'photos/'.Str::random(32).'.jpg';
        $image = function_exists('imagecreatefromstring') ? @imagecreatefromstring((string) file_get_contents($file->getRealPath())) : false;

        if ($image === false) {
            return $file->storeAs('photos', basename($path, '.jpg').'.'.$file->extension(), 'local');
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, 800 / max($width, $height));
        $resized = imagescale($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));

        ob_start();
        imagejpeg($resized ?: $image, null, 82);
        Storage::disk('local')->put($path, (string) ob_get_clean());

        return $path;
    }

    public static function letter(UploadedFile $file): string
    {
        return $file->storeAs('letters', Str::random(32).'.'.$file->extension(), 'local');
    }
}
