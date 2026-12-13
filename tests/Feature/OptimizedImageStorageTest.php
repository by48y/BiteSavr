<?php

namespace Tests\Feature;

use App\Services\OptimizedImageStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OptimizedImageStorageTest extends TestCase
{
    public function test_uploaded_image_is_resized_and_saved_as_webp(): void
    {
        Storage::fake('public');

        $path = app(OptimizedImageStorage::class)->storeWebp(
            UploadedFile::fake()->image('surplus.png', 1600, 800),
            'products'
        );

        $this->assertStringEndsWith('.webp', $path);
        $this->assertTrue(Storage::disk('public')->exists($path));

        $image = imagecreatefromstring(Storage::disk('public')->get($path));
        $this->assertInstanceOf(\GdImage::class, $image);
        $this->assertSame(1200, imagesx($image));
        $this->assertSame(600, imagesy($image));
        imagedestroy($image);
    }
}
