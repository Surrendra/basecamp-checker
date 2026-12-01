<?php

namespace Tests\Feature\Admin;

use App\Services\Administration\GalleryImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GalleryImageTest extends TestCase
{
    public function test_reencoding_removes_appended_metadata_and_uses_generated_private_path(): void
    {
        Storage::fake('local');
        $input = UploadedFile::fake()->image('my-location.png', 2400, 1200);
        file_put_contents($input->getRealPath(), 'private-gps-metadata', FILE_APPEND);
        $image = app(GalleryImage::class)->upload($input, 42);
        $this->assertMatchesRegularExpression('/^basecamp-gallery\/42\/[0-9a-f-]{36}\.jpg$/', $image['path']);
        $bytes = Storage::disk('local')->get($image['path']);
        $this->assertStringNotContainsString('private-gps-metadata', $bytes);
        $this->assertSame('image/jpeg', getimagesizefromstring($bytes)['mime']);
        $this->assertSame(2000, $image['width']);
        $this->assertSame(1000, $image['height']);
    }

    public function test_carousel_accepts_ten_megabytes_but_rejects_larger_images(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->image('slide.jpg', 80, 60);
        $bytes = file_get_contents($file->getRealPath());
        $atLimit = UploadedFile::fake()->createWithContent('slide.jpg', str_pad($bytes, 10 * 1024 * 1024, 'x'));
        $image = app(GalleryImage::class)->upload($atLimit, 42, true);
        Storage::disk('local')->assertExists($image['path']);
        foreach ([[$atLimit, false], [UploadedFile::fake()->createWithContent('large.jpg', str_pad($bytes, 10 * 1024 * 1024 + 1, 'x')), true]] as [$input, $carousel]) {
            try {
                app(GalleryImage::class)->upload($input, 42, $carousel);
                $this->fail('Oversized image accepted.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('photos', $exception->errors());
            }
        }
    }

    public function test_carousel_accepts_24_megapixel_photo_and_downsizes_it(): void
    {
        Storage::fake('local');
        $input = UploadedFile::fake()->image('landscape.jpg', 6000, 4000);
        $image = app(GalleryImage::class)->upload($input, 42, true);
        $this->assertSame(2000, $image['width']);
        $this->assertSame(1333, $image['height']);
        $this->assertSame([2000, 1333], array_slice(getimagesizefromstring(Storage::disk('local')->get($image['path'])), 0, 2));
        $oversized = UploadedFile::fake()->image('too-many-pixels.jpg', 6000, 4001);
        $this->expectException(ValidationException::class);
        app(GalleryImage::class)->upload($oversized, 42, true);
    }

    public function test_invalid_svg_and_excess_dimensions_are_rejected_without_writing_files(): void
    {
        Storage::fake('local');
        foreach ([UploadedFile::fake()->createWithContent('fake.jpg', '<svg xmlns="http://www.w3.org/2000/svg"/>'), UploadedFile::fake()->image('huge.jpg', 4001, 1), UploadedFile::fake()->image('pixels.jpg', 4000, 3100)] as $file) {
            try {
                app(GalleryImage::class)->upload($file, 1);
                $this->fail('Invalid image accepted.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('photos', $e->errors());
            }
        }
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_camera_rotation_and_mirrored_orientations_are_applied_before_exif_is_removed(): void
    {
        Storage::fake('local');
        $source = imagecreatetruecolor(80, 40);
        imagefilledrectangle($source, 0, 0, 39, 19, imagecolorallocate($source, 255, 0, 0));
        imagefilledrectangle($source, 40, 0, 79, 19, imagecolorallocate($source, 0, 255, 0));
        imagefilledrectangle($source, 0, 20, 39, 39, imagecolorallocate($source, 0, 0, 255));
        imagefilledrectangle($source, 40, 20, 79, 39, imagecolorallocate($source, 255, 255, 255));
        ob_start();
        imagejpeg($source, null, 95);
        $jpeg = ob_get_clean();
        imagedestroy($source);
        foreach ([5 => [255, 0, 0], 6 => [0, 0, 255], 7 => [255, 255, 255]] as $orientation => $expected) {
            $exif = "Exif\0\0II\x2a\0".pack('V', 8).pack('v', 1).pack('vvVv', 0x0112, 3, 1, $orientation)."\0\0".pack('V', 0);
            $bytes = substr($jpeg, 0, 2)."\xff\xe1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
            $file = UploadedFile::fake()->createWithContent('camera.jpg', $bytes);
            $photo = app(GalleryImage::class)->upload($file, 1);
            $result = Storage::disk('local')->get($photo['path']);
            $this->assertSame(40, $photo['width']);
            $this->assertSame(80, $photo['height']);
            $this->assertStringNotContainsString("Exif\0\0", $result);
            $image = imagecreatefromstring($result);
            $pixel = imagecolorsforindex($image, imagecolorat($image, 5, 5));
            foreach (['red', 'green', 'blue'] as $channel => $name) {
                $this->assertEqualsWithDelta($expected[$channel], $pixel[$name], 12, 'Orientation '.$orientation.' '.$name);
            }
            imagedestroy($image);
        }
    }
}
