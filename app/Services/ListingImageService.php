<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class ListingImageService
{
    /**
     * Resize an uploaded photo and create a thumbnail.
     * Returns the two stored paths.
     */
    public function store(UploadedFile $file): array
    {
        $manager = new ImageManager(new Driver());
        $name = (string) Str::uuid();

        $main = $manager->read($file->getRealPath())->scaleDown(width: 1200, height: 1200);
        $thumb = $manager->read($file->getRealPath())->scaleDown(width: 500, height: 500);

        $path = "listings/{$name}.webp";
        $thumbPath = "listings/thumbs/{$name}.webp";

        Storage::disk('public')->put($path, (string) $main->toWebp(quality: 80));
        Storage::disk('public')->put($thumbPath, (string) $thumb->toWebp(quality: 75));

        return ['path' => $path, 'thumb_path' => $thumbPath];
    }

    public function delete(?string $path, ?string $thumbPath = null): void
    {
        foreach (array_filter([$path, $thumbPath]) as $file) {
            Storage::disk('public')->delete($file);
        }
    }
}