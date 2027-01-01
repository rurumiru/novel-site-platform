// Controllers are initialized by Alpine on both regular visits and Livewire navigation.
(() => {
    const post = async (url, data = {}) => {
        const response = await fetch(url, {
            method:'POST',
            headers:{
                Accept:'application/json', 'Content-Type':'application/json',
                'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content,
            },
            body:JSON.stringify(data),
        })
        if (response.status === 403) throw Error('Действие недоступно. Проверьте права или срок редактирования.')
        if ([401,419].includes(response.status)) throw Error('Войдите на сайт заново и повторите действие.')
        if (response.status === 422) {
            const json = await response.json()
            throw Error(Object.values(json.errors ?? {}).flat()[0] || 'Проверьте введённые данные.')
        }
        if (!response.ok) throw Error('Не удалось сохранить. Попробуйте ещё раз.')
        return response.json()
    }

    window.forumBook = (endpoint, initialChapter, ...args) => ({
        ...window.bookLookup(...args),
        chapters:[], chapter:'', loadingChapters:false, chapterProblem:'',
        init() {
            this.loadChapters(initialChapter)
            this.$watch('selected', () => {
                this.loadChapters(null)
                this.$dispatch('selection-changed')
            })
        },
        async loadChapters(current) {
            this.chapter = current ? String(current) : ''
            this.chapters = []
            this.chapterProblem = ''
            this.loadingChapters = false
            const id = this.selected?.id
            if (!id) return
            this.loadingChapters = true
            try {
                const response = await fetch(endpoint+'?novel_id='+id, {headers:{Accept:'application/json'}})
                if (!response.ok) throw Error()
                const chapters = await response.json()
                if (id !== this.selected?.id) return
                this.chapters = chapters
                await this.$nextTick()
                this.chapter = chapters.some(c => c.id == current) ? String(current) : ''
            } catch {
                if (id === this.selected?.id) this.chapterProblem = 'Не удалось загрузить главы. Выберите книгу заново.'
            } finally {
                if (id === this.selected?.id) this.loadingChapters = false
            }
        },
    })

    window.forumReactions = (url, counts, mine) => ({
        menu:false, busy:false, counts, mine,
        get rest() {
            return Object.values(this.counts).reduce((a,b) => a + Number(b),0) - Number(this.counts.like || 0)
        },
        async react(emoji) {
            if (this.busy) return
            this.busy = true
            try {
                const data = await post(url,{emoji})
                this.counts = data.breakdown
                this.mine = data.added ? [...this.mine,emoji] : this.mine.filter(value => value !== emoji)
                this.menu = false
            } catch (e) { this.notify(e.message) }
            finally { this.busy = false }
        },
    })

    const blank = () => ({body:'', spoiler:false, sticker:''})
    window.forumTopic = (subscribed, subscribeUrl, answerUrl, previewUrl) => ({
        subscribed, expanded:true, submitting:false, notice:'', error:'',
        caption:'', parent:null, editUrl:'', deleteUrl:'', removeTopic:false, reportUrl:'',
        draft:blank(), original:'', preview:'', palette:false,
        notify(message) {
            this.notice = message
            clearTimeout(this.timer)
            this.timer = setTimeout(() => this.notice = '', 3500)
        },
        async copyLink(url) {
            try {
                await navigator.clipboard.writeText(url)
                this.notify('Ссылка на ответ скопирована')
            } catch { window.prompt('Ссылка на ответ',url) }
        },
        async subscribe() {
            this.submitting = true
            try {
                this.subscribed = (await post(subscribeUrl)).subscribed
                this.notify(this.subscribed ? 'Вы подписаны на ответы' : 'Подписка отменена')
            } catch (e) { this.notify(e.message) }
            finally { this.submitting = false }
        },
        expandAll() {
            this.expanded = !this.expanded
            this.$dispatch('board-expand',this.expanded)
        },
        removeItem(url, topic = false) {
            this.deleteUrl = url
            this.removeTopic = topic
            this.$refs.remove.showModal()
        },
        report(url) {
            this.reportUrl = url
            this.error = ''
            this.$refs.reportModal.querySelector('form').reset()
            this.$refs.reportModal.showModal()
        },
        async sendReport(form) {
            this.submitting = true
            try {
                await post(this.reportUrl,Object.fromEntries(new FormData(form)))
                this.$refs.reportModal.close()
                this.notify('Жалоба отправлена модератору')
            } catch (e) { this.error = e.message }
            finally { this.submitting = false }
        },
        write(parent = null, name = '') {
            this.editUrl = ''
            this.parent = parent
            this.caption = parent ? 'Ответ для '+(name || 'читателя') : 'Ответ в теме'
            this.openEditor(blank())
        },
        edit(url, draft) {
            this.editUrl = url
            this.parent = null
            this.caption = 'Редактирование ответа'
            this.openEditor(draft)
        },
        openEditor(draft) {
            this.preview = this.error = ''
            this.palette = false
            this.draft = draft
            this.original = JSON.stringify(draft)
            this.$refs.composer.showModal()
            this.$nextTick(() => this.$refs.answer.focus())
        },
        closeEditor() {
            if (this.submitting) return
            if (this.original === JSON.stringify(this.draft) || confirm('Закрыть без сохранения ответа?')) this.$refs.composer.close()
        },
        format(mark) {
            this.preview = ''
            const field = this.$refs.answer
            const {selectionStart:start,selectionEnd:end} = field
            const text = this.draft.body
            const left = mark === '> ' && start && text[start-1] !== '\n' ? '\n> ' : mark
            const right = mark === '> ' ? '\n' : mark
            this.draft.body = text.slice(0,start)+left+text.slice(start,end)+right+text.slice(end)
            this.$nextTick(() => {
                field.focus()
                field.setSelectionRange(start+left.length,end+left.length)
            })
        },
        async previewReply() {
            if (this.preview) { this.preview = ''; return }
            this.palette = false
            this.error = ''
            this.submitting = true
            try { this.preview = (await post(previewUrl,this.draft)).html }
            catch (e) { this.error = e.message }
            finally { this.submitting = false }
        },
        async sendReply() {
            if (this.submitting) return
            this.error = ''
            this.submitting = true
            try {
                const data = await post(this.editUrl || answerUrl, {
                    ...this.draft, parent_id:this.parent, _method:this.editUrl ? 'PUT' : 'POST',
                })
                this.$refs.composer.close()
                if (location.href.split('#')[0] === data.url.split('#')[0]) location.reload()
                else location.assign(data.url)
            } catch (e) {
                this.error = e.message
                this.submitting = false
            }
        },
    })
})()
