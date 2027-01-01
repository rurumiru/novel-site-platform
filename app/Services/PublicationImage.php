<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

final class PublicationImage
{
    public const RULE = 'image|mimes:jpeg,png,webp|max:5120|dimensions:max_width=6000,max_height=6000';

    public static function messages(string $field): array
    {
        return [
            "$field.image"=>'Выберите изображение в формате JPG, PNG или WebP.',
            "$field.mimes"=>'Выберите JPG, PNG или WebP.',
            "$field.max"=>'Максимальный размер файла 5 МБ.',
            "$field.dimensions"=>'Размер изображения не должен превышать 6000 × 6000.',
        ];
    }

    public static function save(UploadedFile $file, string $directory): string
    {
        $disk = config('filesystems.media');
        $path = $file->storePublicly($directory.'/'.auth()->id(), $disk);
        abort_unless($path, 500);
        $path = ImageOptimizer::optimize($path, 1400, 84);
        if ($disk === 's3') Storage::disk($disk)->setVisibility($path, 'public');

        return $path;
    }
}
