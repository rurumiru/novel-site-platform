<div class="studio-main">
    <label class="studio-title">
        <textarea name="title" rows="1" required maxlength="200" placeholder="Заголовок {{ $subject }}" aria-label="Заголовок {{ $subject }}">{{ old('title',$publicationTitle) }}</textarea>
        <small data-title-counter></small>
    </label>
    <div class="studio-editor">
        <div data-tools role="toolbar" aria-label="Оформление текста">
            <span class="ql-formats">
                <button type="button" class="ql-bold" title="Жирный" aria-label="Жирный"></button>
                <button type="button" class="ql-italic" title="Курсив" aria-label="Курсив"></button>
                <button type="button" class="ql-underline" title="Подчеркнуть" aria-label="Подчеркнуть"></button>
                <button type="button" class="ql-strike" title="Зачеркнуть" aria-label="Зачеркнуть"></button>
            </span>
            <span class="ql-formats">
                <button type="button" class="ql-header" value="2" title="Подзаголовок" aria-label="Подзаголовок"></button>
                <button type="button" class="ql-blockquote" title="Цитата" aria-label="Цитата"></button>
                <button type="button" class="ql-list" value="ordered" title="Нумерованный список" aria-label="Нумерованный список"></button>
                <button type="button" class="ql-list" value="bullet" title="Маркированный список" aria-label="Маркированный список"></button>
            </span>
            <span class="ql-formats">
                <button type="button" class="ql-link" title="Ссылка" aria-label="Ссылка"></button>
                <button type="button" class="ql-image" title="Вставить изображение" aria-label="Вставить изображение"></button>
                <button type="button" data-spoiler title="Скрыть спойлер" aria-label="Скрыть спойлер"><i class="fa-regular fa-eye-slash"></i><span>Спойлер</span></button>
            </span>
            <span class="ql-formats">
                <button type="button" class="ql-clean" title="Очистить оформление" aria-label="Очистить оформление"></button>
                <button type="button" data-undo title="Отменить" aria-label="Отменить"><i class="fa-solid fa-rotate-left"></i></button>
                <button type="button" data-redo title="Повторить" aria-label="Повторить"><i class="fa-solid fa-rotate-right"></i></button>
            </span>
        </div>
        <textarea name="body" aria-label="Текст {{ $subject }}" rows="14" placeholder="{{ $placeholder }}">{{ $body }}</textarea>
        <div data-quill hidden></div>
        <input type="file" accept="image/png,image/webp,image/jpeg" hidden data-file>
        <div class="studio-counter"><span data-state role="status"></span><span data-counter></span></div>
    </div>
    <p class="studio-hint"><i class="fa-regular fa-eye-slash"></i> Выделите фрагмент и нажмите «Спойлер». Читатели сами решат, открывать ли его.</p>
</div>
