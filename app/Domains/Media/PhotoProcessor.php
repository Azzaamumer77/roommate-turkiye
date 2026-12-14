<?php

namespace App\Domains\Media;

use GdImage;
use Throwable;

/**
 * Turns an upload into fresh WebP files. Only pixels survive, so hidden
 * content and camera location data are left behind.
 */
final class PhotoProcessor
{
    /**
     * @return array{width: int, height: int, files: array<string, string>}
     *
     * @throws InvalidPhoto
     */
    public function process(string $path): array
    {
        $info = @getimagesize($path);

        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new InvalidPhoto('invalid');
        }
        if ($info[0] < config('media.min_side') || $info[1] < config('media.min_side')) {
            throw new InvalidPhoto('too_small');
        }
        // Checked before decoding, which is when the memory is used.
        if (config('media.max_pixels') < $info[0] * $info[1]) {
            throw new InvalidPhoto('too_many_pixels');
        }

        try {
            $image = @imagecreatefromstring((string) file_get_contents($path));
        } catch (Throwable) {
            $image = false;
        }
        if ($image === false) {
            throw new InvalidPhoto('invalid');
        }

        $files = [];
        $size = [0, 0];

        foreach (config('media.variants') as $name => $side) {
            $resized = $this->resize($image, $side);
            if ($info[2] === IMAGETYPE_JPEG) {
                $resized = $this->upright($resized, $path);
            }
            if ($name === 'large') {
                $size = [imagesx($resized), imagesy($resized)];
            }

            ob_start();
            imagewebp($resized, null, config('media.quality'));
            $files[$name] = (string) ob_get_clean();
        }

        return ['width' => $size[0], 'height' => $size[1], 'files' => $files];
    }

    /** Never enlarges. Transparency is kept. */
    private function resize(GdImage $image, int $side): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $side / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $copy = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($copy, false);
        imagesavealpha($copy, true);
        imagecopyresampled($copy, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $copy;
    }

    /** Cameras often store a turned picture with a note saying how to show it. */
    private function upright(GdImage $image, string $path): GdImage
    {
        $orientation = (int) ((@exif_read_data($path) ?: [])['Orientation'] ?? 1);

        if (in_array($orientation, [2, 5, 7, 4], true)) {
            imageflip($image, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
        }

        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => -90,
            default => 0,
        };

        return $angle === 0 ? $image : (imagerotate($image, $angle, 0) ?: $image);
    }
}
