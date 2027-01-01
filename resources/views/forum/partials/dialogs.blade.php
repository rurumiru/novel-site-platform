<dialog x-ref="reportModal" class="journal-dialog board-flag" aria-label="Пожаловаться">
    <form @submit.prevent="sendReport($el)">
        <h2>Пожаловаться</h2>
        <label>Причина
            <select name="reason" required>
                <option value="spam">Спам и реклама</option>
                <option value="abuse">Оскорбления</option>
                <option value="offtopic">Не по теме</option>
                <option value="nsfw">Недопустимый контент</option>
                <option value="other">Другое</option>
            </select>
        </label>
        <textarea name="comment" rows="3" maxlength="1000" placeholder="Подробности для модератора" aria-label="Комментарий к жалобе"></textarea>
        <p x-text="error" role="alert" x-show="error"></p>
        <div>
            <button type="button" class="ink-btn outline" @click="$refs.reportModal.close()">Отмена</button>
            <button class="ink-btn" :disabled="submitting">Отправить</button>
        </div>
    </form>
</dialog>
<dialog x-ref="remove" class="journal-dialog" aria-label="Подтверждение удаления">
    <form method="post" :action="deleteUrl">
        @csrf @method('DELETE')
        <h2 x-text="removeTopic?'Удалить тему?':'Удалить ответ?'"></h2>
        <p x-text="removeTopic?'Обсуждение исчезнет из форума вместе со всеми ответами.':'Остальные сообщения ветки сохранятся.'"></p>
        <div>
            <button type="button" class="ink-btn outline" @click="$refs.remove.close()">Отмена</button>
            <button class="ink-btn">Удалить</button>
        </div>
    </form>
</dialog>
