<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class ImageOptimizer
{
    public static function optimize($path, $maxWidth = 1200, $quality = 75)
    {
        if (! $path || ! Storage::disk(config('filesystems.media'))->exists($path)) {
            return $path;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (in_array($extension, ['webp', 'svg'])) {
            return $path;
        }

        try {
            $manager = new ImageManager(new Driver);
            $image = $manager->decodeBinary(Storage::disk(config('filesystems.media'))->get($path));

            if ($image->width() > $maxWidth) {
                $image->scale(width: $maxWidth);
            }

            $newPath = preg_replace('/\.[^.]+$/', '', $path).'.webp';
            $encoded = $image->encodeUsingFileExtension('webp', quality: $quality);

            if (! Storage::disk(config('filesystems.media'))->put($newPath, (string) $encoded)) {
                throw new \RuntimeException('WebP write failed');
            }

            if ($path !== $newPath) {
                Storage::disk(config('filesystems.media'))->delete($path);
            }

            return $newPath;
        } catch (\Exception $e) {
            Log::error("Ошибка оптимизации {$path}: ".$e->getMessage());

            return $path;
        }
    }
}
