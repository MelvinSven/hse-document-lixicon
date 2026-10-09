<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PhotoThumbnail
{
    /** Originals stay intact. GD is optional; large images use the original preview. */
    public function create(UploadedFile $file, string $originalPath): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $size = @getimagesize($file->getPathname());
        // Bound decoded memory on the 256 MB production host, without refusing
        // an otherwise valid original because it is a high-resolution photo.
        if (! $size || $size[0] * $size[1] > 20000000 || max($size[0], $size[1]) > 10000) {
            return null;
        }

        $source = @imagecreatefromstring($file->getContent());
        if (! $source) {
            return null;
        }

        try {
            if ($file->getMimeType() === 'image/jpeg' && function_exists('exif_read_data')) {
                $exif = @exif_read_data($file->getPathname());
                $orientation = $exif['Orientation'] ?? 1;
                if (in_array($orientation, [2, 4, 5, 7], true)) {
                    imageflip($source, IMG_FLIP_HORIZONTAL);
                }
                $angle = match ($orientation) {
                    3, 4 => 180, 6, 7 => -90, 5, 8 => 90, default => 0,
                };
                if ($angle !== 0) {
                    $rotated = imagerotate($source, $angle, 0);
                    imagedestroy($source);
                    $source = $rotated;
                }
            }

            $width = imagesx($source);
            $height = imagesy($source);
            $scale = min(640 / $width, 480 / $height, 1);
            $preview = imagecreatetruecolor(max(1, (int) ($width * $scale)), max(1, (int) ($height * $scale)));
            imagefill($preview, 0, 0, imagecolorallocate($preview, 255, 255, 255));
            imagecopyresampled($preview, $source, 0, 0, 0, 0, imagesx($preview), imagesy($preview), $width, $height);
            ob_start();
            imagejpeg($preview, null, 80);
            $bytes = ob_get_clean();
            imagedestroy($preview);

            $path = $originalPath.'.thumbnail.jpg';

            return Storage::disk('local')->put($path, $bytes) ? $path : null;
        } finally {
            imagedestroy($source);
        }
    }
}
