<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class ImageConverter
{
    public static function convertToWebp($model, $attribute)
    {
        $path = $model->$attribute;

        if (! $path || ! Storage::disk(config('filesystems.media'))->exists($path)) {
            return;
        }
        if (Str::endsWith($path, '.webp')) {
            return;
        }

        if (! self::canConvertWebp()) {
            \Log::warning('WebP conversion skipped: GD not available or no WebP support.');

            return;
        }

        try {
            $contents = Storage::disk(config('filesystems.media'))->get($path);

            if (class_exists(Driver::class)) {
                $driver = new Driver;
            } elseif (class_exists(\Intervention\Image\Drivers\Imagick\Driver::class)) {
                $driver = new \Intervention\Image\Drivers\Imagick\Driver;
            } else {
                \Log::warning('WebP conversion: no Intervention Image driver available.');

                return;
            }

            $manager = new ImageManager($driver);
            $image = $manager->decodeBinary($contents);

            $newPath = preg_replace('/\.[^.]+$/', '', $path).'.webp';
            $encoded = $image->encodeUsingFileExtension('webp', quality: 80);

            if (! Storage::disk(config('filesystems.media'))->put($newPath, (string) $encoded)) {
                throw new \RuntimeException('WebP write failed');
            }

            if ($path !== $newPath && Storage::disk(config('filesystems.media'))->exists($newPath) && Storage::disk(config('filesystems.media'))->size($newPath) > 0) {
                Storage::disk(config('filesystems.media'))->delete($path);
                $model->$attribute = $newPath;
                $model->saveQuietly();
            }

        } catch (\Exception $e) {
            \Log::error("WebP Conversion Error [{$path}]: ".$e->getMessage());
        }
    }

    private static function canConvertWebp(): bool
    {
        if (extension_loaded('gd')) {
            $info = gd_info();
            if (! empty($info['WebP Support'])) {
                return true;
            }
        }
        if (extension_loaded('imagick')) {
            $formats = \Imagick::queryFormats('WEBP');
            if (! empty($formats)) {
                return true;
            }
        }

        return false;
    }
}
