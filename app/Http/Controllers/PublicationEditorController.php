<?php

namespace App\Http\Controllers;

use App\Services\PublicationImage;
use App\Services\ReviewContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PublicationEditorController extends Controller
{
    public function preview(Request $request)
    {
        $request->validate(['body'=>'required|string|max:200000'], [
            'body.required'=>'Добавьте текст или иллюстрацию.',
            'body.max'=>'Сократите текст до 200 000 символов с учётом оформления.',
        ]);
        return response()->json(['html'=>app(ReviewContent::class)->validated($request->input('body'))]);
    }

    public function image(Request $request)
    {
        $request->validate(['image'=>'required|'.PublicationImage::RULE], PublicationImage::messages('image'));
        $directory = match ($request->route()->getName()) {
            'blog.image' => 'blog_media',
            'forum.image' => 'forum_media',
            default => 'reviews',
        };
        $path = PublicationImage::save($request->file('image'), $directory);

        return response()->json(['url'=>Storage::disk(config('filesystems.media'))->url($path)]);
    }
}
