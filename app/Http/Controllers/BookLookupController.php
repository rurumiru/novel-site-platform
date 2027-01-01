<?php

namespace App\Http\Controllers;

use App\Models\Novel;
use App\Services\BookSearch;
use App\Services\BookVisibility;
use Illuminate\Http\Request;

class BookLookupController extends Controller
{
    public function __invoke(Request $request, BookVisibility $visibility)
    {
        $term = mb_substr(trim($request->string('q')), 0, 120);
        $books = $visibility->books(Novel::query())
            ->when($term !== '', fn ($query) => $query->where(fn ($q) =>
                BookSearch::matches($q, $term, ['title', 'author_name'])
                    ->orWhereHas('publisher', fn ($user) => BookSearch::matches($user, $term, ['name','username']))))
            ->with('publisher:id,name')->orderByDesc('views')->orderBy('id')->limit(7)
            ->get(['id','user_id','title','author_name','cover_image']);

        return response()->json($books->map(self::item(...)));
    }

    public static function item(Novel $book): array
    {
        return [
            'id' => $book->id, 'title' => $book->title, 'author' => $book->publisher?->name ?: $book->author_name,
            'cover' => Novel::storageUrl($book->cover_image), 'url' => route('novel.show', $book),
        ];
    }
}
