@php
    $editing = $review->exists;
    $live = $editing && $review->is_published;
    $back = $editing ? route('reviews.show',$review) : route('reviews.index');
    $category = old('category',$review->category);
@endphp
<div class="journal review-studio">
    <nav class="journal-trail" aria-label="Обзоры">
        <a href="{{ $back }}" wire:navigate><i class="fa-solid fa-arrow-left"></i>{{ $editing?'К обзору':'Все обзоры' }}</a>
    </nav>
    <form method="POST" action="{{ $editing ? route('reviews.update',$review) : route('reviews.store') }}" data-review-editor
          data-preview="{{ route('reviews.preview') }}" data-image="{{ route('reviews.image') }}">
        @csrf
        @if($editing) @method('PATCH') @endif
        <header class="journal-top">
            <h1>{{ $editing ? 'Редактирование обзора' : 'Новый обзор' }}</h1>
            <button type="button" class="ink-btn outline" data-open-preview disabled><i class="fa-regular fa-eye"></i> Предпросмотр</button>
        </header>
        @if($errors->any())
            <div class="journal-flash" role="alert">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif
        <div class="journal-grid">
            @include('partials.publication-editor',['publicationTitle'=>$review->title,'subject'=>'обзора','placeholder'=>'Чем вам запомнилась эта книга?'])
            <aside class="journal-rail studio-settings">
                <section>
                    <h2>Публикация</h2>
                    <div class="studio-panel">
                        <fieldset>
                            <legend>Тип публикации</legend>
                            @foreach(['review'=>'Рецензия','promotion'=>'Продвижение','notice'=>'Объявление'] as $value=>$label)
                                @if($value!=='notice' || $canPin)
                                    <label><input type="radio" name="category" value="{{ $value }}" @checked($category===$value)> {{ $label }}</label>
                                @endif
                            @endforeach
                        </fieldset>
                        <div class="studio-picker" x-data="bookLookup(@js(route('books.lookup')), @js($book))"
                            x-init="$watch('selected', () => $dispatch('selection-changed'))" @click.outside="closeResults()" @keydown.escape="closeResults()">
                            <label for="pick-review-book">Книга <small>необязательно</small></label>
                            <input type="hidden" name="novel_id" :value="selected?.id || ''" value="{{ $book['id'] ?? '' }}">
                            <template x-if="selected">
                                <div class="studio-picked">
                                    <span class="lookup-cover"><template x-if="selected.cover"><img :src="selected.cover" alt=""></template><i x-show="!selected.cover" class="fa-solid fa-book-open"></i></span>
                                    <span><b x-text="selected.title"></b><small x-text="selected.author"></small></span>
                                    <button type="button" title="Убрать книгу" aria-label="Убрать книгу" @click="selected=null;$nextTick(()=>$refs.field.focus())"><i class="fa-solid fa-xmark"></i></button>
                                </div>
                            </template>
                            <div x-show="!selected" class="studio-lookup">
                                <i class="fa-solid fa-magnifying-glass"></i>
                                <input id="pick-review-book" x-ref="field" placeholder="Название или автор" type="search" x-model="term" autocomplete="off"
                                    maxlength="120" @input="search()" @focus="search()" @keydown.down.prevent="step(1)" @keydown.up.prevent="step(-1)"
                                    @keydown.enter.prevent="choose(items[Math.max(0,cursor)])">
                                @include('partials.book-lookup',['picker'=>true])
                            </div>
                        </div>
                        @if($canPin)
                            <label><input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned',$review->is_pinned))> Закрепить в ленте</label>
                        @endif
                        <div class="studio-commit">
                            <button type="submit" name="intent" value="publish" class="ink-btn">
                                <i class="fa-solid fa-{{ $live?'check':'arrow-up-from-bracket' }}"></i> {{ $live?'Сохранить изменения':'Опубликовать' }}
                            </button>
                            @unless($live)
                                <button type="submit" name="intent" value="draft" class="ink-btn outline"><i class="fa-regular fa-floppy-disk"></i> Сохранить черновик</button>
                            @else
                                <a href="{{ $back }}" wire:navigate>Отменить изменения</a>
                            @endunless
                        </div>
                        <p>{{ $live?'После сохранения изменения увидят читатели.':'Черновики доступны в разделе «Мои обзоры».' }}</p>
                    </div>
                </section>
                <div data-problem role="alert" hidden></div>
            </aside>
        </div>
    </form>
    @include('partials.publication-dialogs')
</div>
