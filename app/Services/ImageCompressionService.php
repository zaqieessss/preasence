<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageCompressionService
{
    /**
     * Compress and store an uploaded image file on the public disk.
     */
    public function storeUploadedImage(
        UploadedFile $file,
        string $directory,
        string $prefix = 'img',
        int $maxDimension = 800,
        int $quality = 75,
        string $disk = 'public',
    ): string {
        $raw = $file->get();
        $fallbackExt = strtolower($file->getClientOriginalExtension() ?: 'jpg');

        if ($raw === false || $raw === '') {
            return $file->store($directory, $disk);
        }

        return $this->compressAndStore($raw, $fallbackExt, $directory, $prefix, $maxDimension, $quality, $disk);
    }

    /**
     * Decode, compress, and store a base64 data-URI image on the public disk.
     */
    public function storeBase64Image(
        ?string $base64Data,
        string $directory,
        string $prefix = 'img',
        int $maxDimension = 800,
        int $quality = 75,
        string $disk = 'public',
    ): ?string {
        if (! $base64Data || ! preg_match('/^data:image\/(jpe?g|png|webp);base64,/i', $base64Data, $matches)) {
            return null;
        }

        $commaPos = strpos($base64Data, ',');
        if ($commaPos === false) {
            return null;
        }

        $raw = base64_decode(substr($base64Data, $commaPos + 1), true);
        if ($raw === false || $raw === '' || strlen($raw) > 5 * 1024 * 1024) {
            return null;
        }

        if (@getimagesizefromstring($raw) === false) {
            return null;
        }

        $fallbackExt = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);

        return $this->compressAndStore($raw, $fallbackExt, $directory, $prefix, $maxDimension, $quality, $disk);
    }

    /**
     * Resize (if larger than $maxDimension) and re-encode image binary as JPEG.
     */
    private function compressAndStore(
        string $raw,
        string $fallbackExt,
        string $directory,
        string $prefix,
        int $maxDimension,
        int $quality,
        string $disk,
    ): string {
        $directory = trim($directory, '/');
        $prefixPart = $prefix !== '' ? "{$prefix}-" : '';
        $filenameBase = $prefixPart.now()->format('YmdHis').'-'.Str::random(8);

        $compressed = $this->compressBinaryToJpeg($raw, $maxDimension, $quality);

        if ($compressed === null) {
            $path = "{$directory}/{$filenameBase}.{$fallbackExt}";
            Storage::disk($disk)->put($path, $raw);

            return $path;
        }

        $path = "{$directory}/{$filenameBase}.jpg";
        Storage::disk($disk)->put($path, $compressed);

        return $path;
    }

    private function compressBinaryToJpeg(string $raw, int $maxDimension, int $quality): ?string
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        $source = @imagecreatefromstring($raw);
        if (! $source) {
            return null;
        }

        $source = $this->applyExifOrientation($source, $raw);

        $width = imagesx($source);
        $height = imagesy($source);

        if ($width <= 0 || $height <= 0) {
            imagedestroy($source);

            return null;
        }

        $targetWidth = $width;
        $targetHeight = $height;

        if ($width > $maxDimension || $height > $maxDimension) {
            $ratio = min($maxDimension / $width, $maxDimension / $height);
            $targetWidth = max(1, (int) round($width * $ratio));
            $targetHeight = max(1, (int) round($height * $ratio));
        }

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        if (! $canvas) {
            imagedestroy($source);

            return null;
        }

        // Fill white background so transparent PNG/WebP doesn't turn black in JPEG.
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);

        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        imagedestroy($source);

        ob_start();
        $ok = imagejpeg($canvas, null, max(30, min(95, $quality)));
        $jpegBinary = ob_get_clean();
        imagedestroy($canvas);

        if (! $ok || $jpegBinary === false || $jpegBinary === '') {
            return null;
        }

        return $jpegBinary;
    }

    private function applyExifOrientation(\GdImage $image, string $raw): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $stream = @fopen('php://memory', 'r+');
        if (! $stream) {
            return $image;
        }

        fwrite($stream, $raw);
        rewind($stream);
        $exif = @exif_read_data($stream);
        fclose($stream);

        $orientation = $exif['Orientation'] ?? 1;

        return match ($orientation) {
            3 => imagerotate($image, 180, 0) ?: $image,
            6 => imagerotate($image, -90, 0) ?: $image,
            8 => imagerotate($image, 90, 0) ?: $image,
            default => $image,
        };
    }
}
