<?php

namespace Database\Seeders;

use App\Models\Novel;
use App\Models\Review;
use App\Models\Sticker;
use App\Models\StickerPack;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class DemoDiscussionSeeder extends Seeder
{
    /** Optional fixture for the local reading demo. No notifications or real accounts. */
    public function run(): void
    {
        $book = Novel::where('is_demo', true)->where('cover_image','rurumi/tower.webp')->first();
        $demo = User::where('is_demo', true)->get()->keyBy('username');
        $reader = $demo->get('demo_reader');
        $other = $demo->get('demo_reader2');
        $author = $demo->get('demo_author');
        $chapters = $book?->publishedChapters()->where('is_demo', true)->get();
        if (!$book || !$reader || !$other || !$author || $author->id !== $book->user_id || $chapters->count() < 3) return;
        $first = $chapters[0];
        $original = 'Молодой архивариус находит карту, ведущую к башне, которой нет ни на одной карте мира.';
        $description = '<p>Каждое утро Лев протирает стекло над старой картой города. В понедельник на пустом мысе появилась башня. В полдень изнутри постучали.</p><p>Девочка по ту сторону стекла уверена, что архивариус опоздал на тридцать два года.</p>';
        Novel::withoutTimestamps(fn () => Novel::whereKey($book->id)
            ->whereIn('description', [$original, '<p>'.$original.'</p>'])->update(['description'=>$description]));


        $pack = StickerPack::firstOrCreate(['slug'=>'rurumi-demo'], ['name'=>'Rurumi']);
        Sticker::firstOrCreate(['slug'=>'rurumi-read'], [
            'name'=>'Читаю дальше', 'image_path'=>'rurumi/guide.webp', 'pack_id'=>$pack->id,
        ]);
        Cache::forget('eri-stickers-map');

        foreach ([
            [$reader,'Карта, в которую хочется заглянуть','Обычно я пролистываю описания старых городов. А тут вернулся на первую страницу и проверил, где у Льва стояла лампа.'],
            [$other,'Тихая история с тайной','Понравились разговоры через стекло. Пара коротких реплик, и уже слышишь, как в пустом зале архива стучит дождь.'],
        ] as [$user,$title,$text]) {
            Review::firstOrCreate(['novel_id'=>$book->id,'user_id'=>$user->id], [
                'title'=>$title, 'body'=>'<p>'.e($text).'</p>', 'category'=>'review', 'is_published'=>true,
                'is_demo'=>true, 'last_activity_at'=>now()->subDay(), 'created_at'=>now()->subDay(),
            ]);
        }

        $add = function ($target, $user, $hours, $body, $parent = null) {
            return $target->comments()->firstOrCreate([
                'user_id'=>$user->id, 'content'=>$body, 'parent_id'=>$parent?->id,
            ], ['created_at'=>now()->subHours($hours)]);
        };
        $post = Review::where(['novel_id'=>$book->id, 'user_id'=>$reader->id, 'is_demo'=>true,
            'title'=>'Карта, в которую хочется заглянуть'])->first();
        if ($post) {
            $intro = '<p>Обычно я пролистываю описания старых городов. А тут вернулся на первую страницу и проверил, где у Льва стояла лампа.</p>';
            if ($post->body === $intro) {
                $post->update(['body'=>$intro
                    .'<p>У меня в детстве был атлас с калькой между страницами. Если перевернуть тонкий листок, поверх рек и гор ложились дороги. Примерно с таким чувством я читал первые главы. Улицы те же, но стоит Льву отойти от окна, и на знакомом мысе уже что-то изменилось.</p>'
                    .'<h2>Два прогноза погоды</h2>'
                    .'<blockquote>У нас с утра шторм.</blockquote>'
                    .'<p>Эта короткая реплика зацепила сильнее самой башни. Пока Лев пытается разобраться с картой, у человека по ту сторону стекла идёт свой день. Мне сразу захотелось узнать, что видно из её окна.</p>'
                    .'<details><summary>Спойлер к первой главе</summary>Когда выясняется, сколько лет прошло, особенно жалко дедушку. Я перечитал эпизод с блокнотом. Строчка про обед с первого раза вообще не запомнилась.</details>'
                    .'<p>В середине темп чуть проседает, особенно когда Лев перебирает ключи. И всё же, если любите разгадывать загадки по мелочам, дайте этой истории хотя бы две главы.</p>']);
            }
            $reply = $add($post, $other, 8, 'Вот и я после этой фразы полез искать, какая погода была в городе в самом начале. Спасибо за наводку про лампу!');
            $reply->recommendations()->firstOrCreate(['user_id'=>$reader->id]);
            $add($post, $reader, 7, 'А попробуйте ещё сравнить, куда падает тень в архиве и на карте.', $reply);
            $add($post, $author, 5, "[sticker:rurumi-read]\nОчень люблю читать такие догадки. Буду ждать ваших впечатлений от третьей главы.");
            $add($post, $other, 2, 'Про атлас с калькой прямо в точку. До сих пор храню такой на полке.');
            Review::withoutTimestamps(fn () => $post->update(['comments_count'=>$post->comments()->count()]));
        }

        $thread = $add($first, $reader, 22, "[sticker:rurumi-read]\nЗакрыла окно, пока читала. Теперь тоже прислушиваюсь, не стучит ли кто-нибудь с той стороны стекла.");
        $add($first, $author, 20, 'Лучше проверьте, на месте ли ключи.', $thread);
        $add($first, $other, 17, 'А я сразу пошёл смотреть старый атлас.', $thread);
        $thread->recommendations()->firstOrCreate(['user_id'=>$other->id]);
        $thread->recommendations()->firstOrCreate(['user_id'=>$author->id]);
        $thread->likes()->firstOrCreate(['user_id'=>$other->id]);

        $question = $add($book, $other, 15, 'Будет ли рисунок карты целиком? Хочется увидеть, как далеко от мыса находится архив.');
        $question->recommendations()->firstOrCreate(['user_id'=>$reader->id]);
        $add($book, $author, 13, 'Пока могу сказать, что из окна архива видно море.', $question);
        $add($first, $other, 9, 'Деталь с блокнотом сначала показалась забавной, а потом стало грустно. <details><summary>Спойлер к первой главе</summary>У дедушки в расписании остался один обед. А если он ждал, что девочка вернётся именно к этому времени?</details>');
        $add($chapters[1], $reader, 7, 'Три ключа, а я до сих пор думаю про семь линий в самом начале.');
        $add($first, $reader, 4, '«У нас с утра шторм». Вот тут я и поняла, что придётся читать дальше.');
        $add($book, $reader, 2, 'Как здорово, что на обложке можно разглядеть саму башню. После первых глав смотришь на неё совсем по-другому.');
    }
}
