<?php

namespace App\Forum\Support;

use App\Models\Sticker;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class ReplyContent
{
    public static function stickers()
    {
        return Sticker::where('is_active', true)
            ->where(fn ($q) => $q->whereNull('pack_id')->orWhereHas('pack', fn ($pack) => $pack->where('is_active', true)));
    }

    public static function fromRequest(Request $request): string
    {
        $data = $request->validate([
            'body'=>'nullable|string|max:30000',
            'spoiler'=>'nullable|boolean',
            'sticker'=>'nullable|string|max:100|regex:/^[a-zA-Z0-9_-]+$/',
        ], ['body.max'=>'Сократите ответ до 30 000 символов.']);
        $text = trim($data['body'] ?? '');
        if ($slug = $data['sticker'] ?? null) {
            if (!self::stickers()->where('slug', $slug)->exists()) {
                throw ValidationException::withMessages(['body'=>'Этот стикер больше недоступен.']);
            }
            $text = trim('[sticker:'.$slug."]\n".$text);
        }
        if ($text === '') throw ValidationException::withMessages(['body'=>'Введите текст или выберите стикер.']);
        return $request->boolean('spoiler') ? '||'.$text.'||' : $text;
    }

    public static function unpack(string $source): array
    {
        $spoiler = strlen($source) > 4 && str_starts_with($source, '||') && str_ends_with($source, '||');
        if ($spoiler) $source = substr($source, 2, -2);
        $sticker = '';
        if (preg_match('/^\[sticker:([a-zA-Z0-9_-]+)\](?:\R|$)/', $source, $match)) {
            $sticker = $match[1];
            $source = substr($source, strlen($match[0]));
        }
        return ['body'=>$source, 'spoiler'=>$spoiler, 'sticker'=>$sticker];
    }

    public static function render(string $source): string
    {
        $data = self::unpack($source);
        $html = MarkdownRenderer::render($data['body']);
        if ($data['sticker'] && ($sticker = self::stickers()->where('slug', $data['sticker'])->first())) {
            $html = '<img class="board-sticker" loading="lazy" src="'.e($sticker->url).'" alt="Стикер">'.$html;
        }
        return $data['spoiler'] ? '<details><summary>Спойлер</summary>'.$html.'</details>' : $html;
    }
}
