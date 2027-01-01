import Quill from 'quill'
import 'quill/dist/quill.snow.css'

class Spoiler extends Quill.import('blots/block/embed') {
    static blotName = 'spoiler'
    static tagName = 'DETAILS'

    static create(value) {
        const element = super.create()
        element.contentEditable = 'false'
        const summary = document.createElement('summary')
        summary.textContent = value.label || 'Спойлер'
        element.append(summary, document.createTextNode(value.text))
        return element
    }

    static value(element) {
        const copy = element.cloneNode(true)
        const summary = copy.querySelector('summary')
        summary?.remove()
        return { label: summary?.textContent, text: copy.textContent }
    }

    html() { return this.domNode.outerHTML }
}
Quill.register(Spoiler, true)

export function mountReviewEditor(form) {
    const find = (selector) => form.closest('.review-studio').querySelector(selector)
    const input = form.elements.body
    const title = form.elements.title
    const host = find('[data-quill]')
    const toolbar = find('[data-tools]')
    const preview = find('[data-preview-modal]')
    const insert = find('[data-insert]')
    const fields = insert.querySelector('form').elements
    const status = find('[data-state]')
    const error = find('[data-problem]')
    const upload = find('[data-file]')
    const open = find('[data-open-preview]')
    const controller = new AbortController()
    const { signal } = controller
    let selection, mode, dirty = false, busy = false
    const q = new Quill(host, {
        theme: 'snow',
        placeholder: input.placeholder,
        formats: ['bold','italic','underline','strike','header','blockquote','list','link','image','spoiler','code','code-block','script'],
        modules: {
            history: { userOnly: true },
            toolbar: {
                container: toolbar,
                handlers: {
                    link(active) {
                        if (active) promptInsert('link')
                        else q.format('link', false, 'user')
                    },
                    image() { selection = q.getSelection(true); upload.click() }
                }
            },
            uploader: { handler: (range, files) => addImages(range, files) }
        }
    })
    q.clipboard.dangerouslyPasteHTML(input.value, 'silent')
    q.history.clear()
    q.root.setAttribute('aria-label', 'Текст обзора')
    q.root.setAttribute('role','textbox')
    q.root.setAttribute('aria-multiline','true')
    toolbar.querySelectorAll('button[title]').forEach(btn => btn.setAttribute('aria-label', btn.title))
    input.hidden = true
    host.hidden = false
    open.disabled = false

    let timer
    function sync() {
        clearTimeout(timer)
        const length = q.getLength() - 1
        input.value = length ? q.getSemanticHTML() : ''
        const signs = q.getText().trimEnd().length + Array.from(q.root.querySelectorAll('details')).reduce((n, d) => n + d.textContent.length, 0)
        find('[data-counter]').textContent = signs.toLocaleString('ru') + ' зн.'
        find('[data-title-counter]').textContent = title.value.length + ' / 200'
    }
    function changed() {
        dirty = true
        if (!busy) status.textContent = 'Есть несохранённые изменения'
        error.hidden = true
    }
    function problem(message) {
        error.textContent = message
        error.hidden = false
        error.scrollIntoView({block:'nearest'})
    }
    function working(state, message) {
        busy = state
        status.textContent = message
        open.disabled = state
        form.querySelectorAll('button[type=submit]').forEach(btn => btn.disabled = state)
    }
    async function send(url, data) {
        const response = await fetch(url, {
            method:'POST', body:data, signal,
            headers:{ Accept:'application/json', 'X-CSRF-TOKEN':form.elements._token.value }
        })
        const result = await response.json().catch(() => ({}))
        if (!response.ok) throw Error(Object.values(result.errors || {}).flat()[0] ||
            (response.status === 419 ? 'Обновите страницу и войдите снова.' : 'Не удалось сохранить данные. Повторите попытку.'))
        return result
    }
    async function addImages(range, files) {
        if (busy || !files.length) return
        working(true, 'Загрузка иллюстрации…')
        q.disable()
        try {
            let at = range.index
            for (const file of files) {
                if (!['image/jpeg','image/webp','image/png'].includes(file.type) || file.size > 5242880)
                    throw Error('Выберите JPG, PNG или WebP до 5 МБ.')
                const data = new FormData()
                data.append('image', file)
                const { url } = await send(form.dataset.image, data)
                if (!url) throw Error('Не удалось загрузить иллюстрацию.')
                q.insertEmbed(at++, 'image', url)
                q.insertText(at++, '\n')
                q.setSelection(at, 0)
            }
        } catch (e) { problem(e.message) }
        finally {
            q.enable()
            upload.value = ''
            working(false, dirty ? 'Есть несохранённые изменения' : '')
        }
    }
    upload.onchange = () => addImages(selection, upload.files)

    function promptInsert(type, existing = null) {
        mode = type
        const link = type === 'link'
        selection = existing ? {index: q.getIndex(Quill.find(existing)), length: 1} : q.getSelection(true)
        const text = q.getText(selection.index, selection.length)
        const value = existing && Spoiler.value(existing)
        insert.querySelector('h2').textContent = link ? 'Вставить ссылку' : 'Скрытый фрагмент'
        find('[data-caption]').textContent = link ? 'Текст ссылки' : 'Название спойлера'
        find('[data-prompt]').textContent = link ? 'Адрес страницы' : 'Скрытый текст'
        fields.label.value = link ? text : value?.label || 'Спойлер'
        fields.value.value = link ? '' : value?.text || text
        fields.value.rows = link ? 2 : 5
        fields.value.setCustomValidity('')
        insert.showModal()
        fields.value.focus()
    }
    fields.value.oninput = () => fields.value.setCustomValidity('')
    insert.querySelector('form').onsubmit = event => {
        event.preventDefault()
        const text = fields.value.value.trim()
        const label = fields.label.value.trim()
        if (!text || (mode === 'link' && !/^(?:https?:\/\/[^\s/]+|\/(?!\/))\S*$/i.test(text))) {
            fields.value.setCustomValidity(!text ? 'Введите текст.' : 'Введите ссылку с https:// или путь от корня сайта.')
            return fields.value.reportValidity()
        }
        insert.close()
        const { index, length } = selection
        q.history.cutoff()
        if (length) q.deleteText(index, length, 'user')
        if (mode === 'link') {
            q.insertText(index, label || text, {link:text}, 'user')
            q.setSelection(index + (label || text).length)
        } else {
            q.insertEmbed(index, 'spoiler', {label, text}, 'user')
            const spoiler = q.scroll.descendants(Spoiler).find(blot => q.getIndex(blot) >= index)
            const after = spoiler ? q.getIndex(spoiler)+1 : index+1
            if (after >= q.getLength()) q.insertText(after, '\n', 'user')
            q.setSelection(after)
        }
        q.history.cutoff()
    }
    q.root.addEventListener('click', event => {
        const spoiler = event.target.closest('details')
        if (!spoiler) return
        event.preventDefault()
        promptInsert('spoiler', spoiler)
    })
    find('[data-spoiler]').onclick = () => promptInsert('spoiler')
    find('[data-undo]').onclick = () => q.history.undo()
    find('[data-redo]').onclick = () => q.history.redo()
    for (const modal of [preview, insert]) {
        modal.querySelector('[data-cancel]').onclick = () => modal.close()
        modal.onclick = event => { if (event.target === modal) modal.close() }
    }
    open.onclick = async () => {
        sync()
        if (!input.value) return problem('Добавьте текст или иллюстрацию для предпросмотра.')
        const data = new FormData()
        data.append('body', input.value)
        working(true, 'Подготовка предпросмотра…')
        try {
            const { html } = await send(form.dataset.preview, data)
            const thumb = find('[data-cover-thumb]')
            const cover = preview.querySelector('[data-preview-cover]')
            if (thumb && !thumb.hidden) {
                cover.src = thumb.src
                cover.hidden = false
            } else cover.hidden = true
            preview.querySelector('h1').textContent = title.value || 'Без заголовка'
            preview.querySelector('.essay').innerHTML = html
            preview.showModal()
            preview.scrollTop = 0
        } catch(e) { problem(e.message) }
        finally { working(false, dirty ? 'Есть несохранённые изменения' : '') }
    }
    q.on('text-change', () => {
        if (form.elements.body_unchanged) form.elements.body_unchanged.value = '0'
        changed()
        clearTimeout(timer)
        timer = setTimeout(sync, 140)
    })
    form.addEventListener('input', event => {
        if (event.target !== find('#pick-review-book')) changed()
    })
    find('.studio-picker')?.addEventListener('selection-changed', changed)
    if (form.elements.cover) {
        const cover = form.elements.cover
        const thumb = find('[data-cover-thumb]')
        const remove = find('[data-remove-cover]')
        const clear = form.elements.remove_cover
        const original = thumb.getAttribute('src')
        let url
        function setCover(src) {
            thumb.hidden = !src
            remove.hidden = !src
            if (src) thumb.src = src
            else thumb.removeAttribute('src')
            find('[data-cover-label]').textContent = src ? 'Заменить' : 'Выбрать обложку'
        }
        cover.onchange = () => {
            const file = cover.files[0]
            if (!file) return
            if (!['image/jpeg','image/webp','image/png'].includes(file.type) || file.size > 5242880) {
                cover.value = ''
                setCover(clear.value === '1' ? null : original)
                return problem('Выберите JPG, PNG или WebP до 5 МБ.')
            }
            if (url) URL.revokeObjectURL(url)
            url = URL.createObjectURL(file)
            clear.value = '0'
            setCover(url)
            changed()
        }
        remove.onclick = () => {
            cover.value = ''
            clear.value = '1'
            setCover(null)
            changed()
        }
        setCover(clear.value === '1' ? null : original)
        signal.addEventListener('abort', () => { if (url) URL.revokeObjectURL(url) })
    }
    title.addEventListener('input', () => {
        title.value = title.value.replace(/[\n\r]+/g, ' ')
        sync()
    })
    title.addEventListener('keydown', event => {
        if (event.key === 'Enter' && !event.isComposing) {
            event.preventDefault()
            q.focus()
        }
    })
    if (!CSS.supports('field-sizing:content')) {
        const resize = () => {
            title.style.height = 'auto'
            title.style.height = title.scrollHeight + 'px'
        }
        title.addEventListener('input', resize)
        window.addEventListener('resize', resize, { signal })
        resize()
    }
    form.addEventListener('submit', event => {
        sync()
        if (busy || !input.value || !title.value.trim()) {
            event.preventDefault()
            problem(busy ? 'Дождитесь загрузки.' : !title.value.trim() ? 'Введите заголовок.' : 'Добавьте текст или иллюстрацию.')
            return
        }
        if (event.submitter?.dataset.confirm && !confirm(event.submitter.dataset.confirm)) {
            event.preventDefault()
            return
        }
        dirty = false
    })
    const guard = event => { if (dirty) { event.preventDefault(); event.returnValue = true } }
    const leave = event => { if (dirty && !confirm('Покинуть страницу без сохранения изменений?')) event.preventDefault() }
    window.addEventListener('beforeunload', guard)
    document.addEventListener('livewire:navigate', leave)
    document.addEventListener('livewire:navigating', () => {
        clearTimeout(timer)
        controller.abort()
        window.removeEventListener('beforeunload', guard)
        document.removeEventListener('livewire:navigate', leave)
    }, {once:true})
    sync()
}
