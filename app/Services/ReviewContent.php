<?php

namespace App\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

final class ReviewContent
{
    private HtmlSanitizer $cleaner;

    public function __construct()
    {
        $config = (new HtmlSanitizerConfig())
            ->withMaxInputLength(200000)
            ->allowLinkSchemes(['http', 'https'])->allowRelativeLinks()
            ->allowMediaSchemes(['http', 'https'])->allowRelativeMedias()
            ->allowElement('a', ['href', 'title'])->forceAttribute('a', 'rel', 'nofollow noopener noreferrer')
            ->allowElement('img', ['src', 'alt', 'title'])->forceAttribute('img', 'loading', 'lazy')
            ->dropElement('script')->dropElement('style');

        foreach (explode(' ', 'p br strong b em i u s strike del ul ol li blockquote h1 h2 h3 h4 pre code hr details summary span div sub sup') as $tag) {
            $config = $config->allowElement($tag);
        }
        $this->cleaner = new HtmlSanitizer($config);
    }

    public function clean(string $html): string
    {
        return $this->cleaner->sanitize($html);
    }

    public function validated(string $body): string
    {
        $html = $this->clean($body);
        if (ReviewContent::text($html) === '' && !str_contains($html, '<img ')) {
            throw ValidationException::withMessages(['body'=>'Добавьте текст или иллюстрацию.']);
        }
        return $html;
    }

    public static function text(string $html): string
    {
        $html = preg_replace('~</(?:p|li|div|h[1-4]|blockquote|summary)>|<br\s*/?>~i', ' ', $html);
        return Str::squish(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    public static function excerpt(string $html, int $length = 175): string
    {
        // Never reveal the contents of collapsed spoilers in search or card previews.
        if (stripos($html, '<details') === false) {
            return Str::limit(self::text($html), $length);
        }

        $visible = '';
        $depth = 0;
        foreach (preg_split('~(</?details\b[^>]*>)~i', $html, -1, PREG_SPLIT_DELIM_CAPTURE) as $i => $part) {
            if ($i % 2 === 0) {
                if ($depth === 0) $visible .= $part;
            } elseif (str_starts_with($part, '</')) {
                $depth = max(0, $depth - 1);
            } elseif ($depth++ === 0) {
                $visible .= ' … ';
            }
        }
        return Str::limit(self::text($visible), $length);
    }
}
