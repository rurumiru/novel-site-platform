<dialog class="journal-dialog studio-insert" data-insert>
    <form>
        <h2></h2>
        <label><span data-caption></span><input type="text" maxlength="160" name="label"></label>
        <label><span data-prompt></span><textarea rows="4" name="value" required></textarea></label>
        <div><button class="ink-btn outline" type="button" data-cancel>Отмена</button><button class="ink-btn">Готово</button></div>
    </form>
</dialog>
<dialog class="studio-preview journal-dialog" data-preview-modal>
    <div>
        <header><span>Предпросмотр</span><button type="button" data-cancel aria-label="Закрыть предпросмотр"><i class="fa-solid fa-xmark"></i></button></header>
        <h1></h1>
        <img data-preview-cover hidden alt="Обложка записи">
        <div class="essay"></div>
    </div>
</dialog>
