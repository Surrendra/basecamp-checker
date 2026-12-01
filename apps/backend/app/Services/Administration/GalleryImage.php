<?php

namespace App\Services\Administration;

use App\Models\BasecampCarouselImage;
use App\Models\BasecampPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GalleryImage
{
    /** Decode and re-encode to strip EXIF/location data and all original metadata. */
    public function upload(UploadedFile $file, int $basecampId, bool $carousel = false): array
    {
        $size = $file->isValid() ? @getimagesize($file->getRealPath()) : false;
        if (! $size || $file->getSize() > ($carousel ? 10 : 2) * 1024 * 1024 || ! in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $size[0] > ($carousel ? 6000 : 4000) || $size[1] > ($carousel ? 6000 : 4000) || $size[0] * $size[1] > ($carousel ? 24000000 : 12000000)) {
            throw ValidationException::withMessages(['photos' => __($carousel ? 'carousel.invalid' : 'gallery.invalid')]);
        }
        if (! extension_loaded('gd')) {
            throw new \RuntimeException('Gallery processing requires PHP GD.');
        }
        $source = @imagecreatefromstring(file_get_contents($file->getRealPath()));
        if (! $source) {
            throw ValidationException::withMessages(['photos' => __($carousel ? 'carousel.invalid' : 'gallery.invalid')]);
        }
        try {
            // Apply camera orientation before stripping metadata, when EXIF is available.
            if ($size[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $orientation = (@exif_read_data($file->getRealPath()) ?: [])['Orientation'] ?? 1;
                if (in_array($orientation, [2, 4, 5, 7], true)) {
                    imageflip($source, IMG_FLIP_HORIZONTAL);
                }
                $angle = match ($orientation) {
                    3, 4 => 180, 6, 7 => -90, 5, 8 => 90, default => 0
                };
                if ($angle) {
                    $rotated = imagerotate($source, $angle, 0);
                    if ($rotated === false) {
                        throw new \RuntimeException('Image orientation failed.');
                    }
                    imagedestroy($source);
                    $source = $rotated;
                }
            }
            $ratio = min(1, 2000 / max(imagesx($source), imagesy($source)));
            $width = max(1, (int) round(imagesx($source) * $ratio));
            $height = max(1, (int) round(imagesy($source) * $ratio));
            $output = imagecreatetruecolor($width, $height);
            try {
                imagefill($output, 0, 0, imagecolorallocate($output, 255, 255, 255));
                imagecopyresampled($output, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));
                ob_start();
                try {
                    $encoded = imagejpeg($output, null, 85);
                    $bytes = ob_get_contents();
                } finally {
                    ob_end_clean();
                }
                if (! $encoded || ! is_string($bytes) || $bytes === '') {
                    throw new \RuntimeException('Gallery image encoding failed.');
                }
            } finally {
                imagedestroy($output);
            }
        } finally {
            imagedestroy($source);
        }
        $path = ($carousel ? 'basecamp-carousel/' : 'basecamp-gallery/').$basecampId.'/'.Str::uuid().'.jpg';
        if (! Storage::disk('local')->put($path, $bytes)) {
            throw new \RuntimeException('Gallery storage failed.');
        }

        return compact('path', 'width', 'height');
    }

    public function response(BasecampPhoto|BasecampCarouselImage $photo)
    {
        $directory = $photo instanceof BasecampCarouselImage ? 'basecamp-carousel' : 'basecamp-gallery';
        abort_unless(preg_match('/\A'.$directory.'\/'.(int) $photo->basecamp_id.'\/[0-9a-f-]{36}\.jpg\z/D', $photo->path)
            && Storage::disk('local')->exists($photo->path), 404);

        return Storage::disk('local')->response($photo->path, 'photo.jpg', [
            'Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }
}
