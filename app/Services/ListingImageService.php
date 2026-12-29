<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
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
        try {
            $manager = new ImageManager(new Driver());
            $name = (string) Str::uuid();

            // Read once, fix phone rotation, shrink
            $main = $manager->read($file->getRealPath())
                ->orient()
                ->scaleDown(width: 1200, height: 1200)
                ->toWebp(quality: 80);

            $mainBinary = (string) $main;

            // Build the thumbnail from the smaller copy to save memory
            $thumbBinary = (string) $manager->read($mainBinary)
                ->scaleDown(width: 500, height: 500)
                ->toWebp(quality: 75);

            $path = "listings/{$name}.webp";
            $thumbPath = "listings/thumbs/{$name}.webp";

            Storage::disk('public')->put($path, $mainBinary);
            Storage::disk('public')->put($thumbPath, $thumbBinary);

            return ['path' => $path, 'thumb_path' => $thumbPath];
        } catch (\Throwable $e) {
            Log::error('Photo processing failed: ' . $e->getMessage());

            throw ValidationException::withMessages([
                'photos' => 'We could not process one of your photos. Try a smaller or different image.',
            ]);
        }
    }

    public function delete(?string $path, ?string $thumbPath = null): void
    {
        foreach (array_filter([$path, $thumbPath]) as $file) {
            Storage::disk('public')->delete($file);
        }
    }
}