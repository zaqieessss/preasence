<?php

namespace Tests\Feature;

use App\Services\ImageCompressionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageCompressionTest extends TestCase
{
    public function test_uploaded_large_image_is_resized_and_compressed_to_jpeg(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('selfie.png', 2000, 1500);
        $originalSize = $file->getSize();

        $service = app(ImageCompressionService::class);
        $storedPath = $service->storeUploadedImage($file, 'attendance-photos', 'in');

        $this->assertStringStartsWith('attendance-photos/in-', $storedPath);
        $this->assertStringEndsWith('.jpg', $storedPath);
        Storage::disk('public')->assertExists($storedPath);

        $storedBinary = Storage::disk('public')->get($storedPath);
        $dimensions = getimagesizefromstring($storedBinary);

        $this->assertNotFalse($dimensions);
        $this->assertSame(800, $dimensions[0]);
        $this->assertSame(600, $dimensions[1]);
        $this->assertSame(IMAGETYPE_JPEG, $dimensions[2]);
        $this->assertLessThan($originalSize, strlen($storedBinary));
    }

    public function test_base64_large_image_is_resized_and_compressed_to_jpeg(): void
    {
        Storage::fake('public');

        $img = imagecreatetruecolor(1600, 1200);
        $blue = imagecolorallocate($img, 30, 100, 220);
        imagefill($img, 0, 0, $blue);
        ob_start();
        imagepng($img);
        $rawPng = ob_get_clean();
        imagedestroy($img);

        $dataUri = 'data:image/png;base64,'.base64_encode($rawPng);

        $service = app(ImageCompressionService::class);
        $storedPath = $service->storeBase64Image($dataUri, 'attendance-photos', 'out');

        $this->assertNotNull($storedPath);
        $this->assertStringStartsWith('attendance-photos/out-', $storedPath);
        $this->assertStringEndsWith('.jpg', $storedPath);
        Storage::disk('public')->assertExists($storedPath);

        $storedBinary = Storage::disk('public')->get($storedPath);
        $dimensions = getimagesizefromstring($storedBinary);

        $this->assertNotFalse($dimensions);
        $this->assertSame(800, $dimensions[0]);
        $this->assertSame(600, $dimensions[1]);
        $this->assertSame(IMAGETYPE_JPEG, $dimensions[2]);
    }

    public function test_invalid_base64_image_returns_null(): void
    {
        Storage::fake('public');

        $service = app(ImageCompressionService::class);

        $this->assertNull($service->storeBase64Image('not-an-image', 'attendance-photos', 'in'));
        $this->assertNull($service->storeBase64Image('data:image/png;base64,invalid!!!', 'attendance-photos', 'in'));
    }
}
