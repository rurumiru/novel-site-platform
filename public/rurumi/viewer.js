// The reader is mounted and disposed with its Alpine root on every chapter change.
;(() => {
    const clamp = (n, min, max) => Math.min(max, Math.max(min, n))
    const limits = {
        size: ['reader_font_size', 18, 14, 34, 1],
        width: ['reader_width', 870, 510, 990, 60],
        leading: ['ru_leading', 2, 1.4, 2.4, .1],
        gap: ['ru_paragraph', 1.8, 0, 3, .2],
    }
    const get = key => { try { return localStorage.getItem(key) } catch { return null } }
    const put = (key, value) => {
        try { localStorage.setItem(key, String(value)) } catch { /* Private browsing can disallow storage. */ }
    }
    const option = (key, choices) => choices.includes(get(key)) ? get(key) : choices[0]
    const scroll = (y, smooth = false) => window.scrollTo({
        top: y, behavior: smooth && !matchMedia('(prefers-reduced-motion: reduce)').matches ? 'smooth' : 'instant',
    })
    const titles = {
        signin: 'Вход в аккаунт', settings: 'Настройки чтения', comments: 'Комментарии', history: 'История чтения',
        typo: 'Сообщить об опечатке', report: 'Пожаловаться на главу', beta: 'Заметка бета-ридера',
        note: 'Примечание', image: 'Иллюстрация', share: 'Поделиться главой', help: 'Как читать',
    }
    const wide = matchMedia('(min-width: 1150px)')
    const dimensions = () => Math.max(0, document.documentElement.scrollHeight - window.innerHeight)
    const recentKey = 'rurumi.recent'
    function recentChapters() {
        try {
            return JSON.parse(get(recentKey) || '[]').filter(row =>
                Number.isSafeInteger(row?.novel) && Number.isSafeInteger(row?.id))
        } catch { return [] }
    }

    window.rurumiReader = raw => {
        const data = JSON.parse(raw)
        const listeners = new AbortController()
        const signal = listeners.signal
        const localKey = 'read_percent_' + data.id
        const settings = {}
        for (const [name, [key, fallback, min, max]] of Object.entries(limits)) {
            const n = Number(get(key) ?? fallback)
            settings[name] = Number.isFinite(n) ? clamp(n, min, max) : fallback
        }
        let pending, timer, notification, idle, selectionTimer, frame, restoring = true
        let sendingProgress = false
        let restoreUntil = 0
        let observer
        let previousY = 0
        const resume = new URLSearchParams(location.hash.slice(1)).get('read')
        const stored = clamp(data.user ? data.position : Number(get(localKey)) || 0, 0, 100)
        const initial = resume !== null ? clamp(Number(resume) || 0, 0, 100)
            : stored >= 99.5 && !data.fromBookmark ? 0 : stored
        const on = (target, type, fn) => target.addEventListener(type, fn, { passive: true, signal })

        return {
            ...settings,
            id: data.id, recent: [], query: '', reverse: false, panel: '', backPanel: false,
            theme: option('reader_paper', ['auto','light','dark','sepia']),
            face: option('ru_face', ['sans','serif']), guide: get('ru_guide') !== 'off',
            pinned: false, quiet: false, moving: false, full: false, canFullscreen: !!document.fullscreenEnabled,
            percent: initial, target: initial, scrollable: false, message: '', saved: data.saved, mark: data.mark, bookmarkBusy: false,
            finished: data.completed || stored > 90, saving: false, saveError: false,
            picture: '', zoom: false, noteLabel: '', noteBody: '',
            selection: '', bubbleX: 0, bubbleY: 0, fragment: '', reason: '', feedback: '', busy: false,
            commentCount: data.comments,
            get paper() {
                return this.theme === 'auto' ? (get('theme') === 'dark' ? 'dark' : 'light') : this.theme
            },
            get loginUrl() {
                const url = new URL(data.login)
                url.searchParams.set('reader', data.id)
                if (this.panel === 'comments') url.searchParams.set('discussion', 1)
                url.searchParams.set('at', this.percent.toFixed(2))
                return url.href
            },
            get panelTitle() {
                return this.panel === 'comments' ? 'Комментарии · ' + this.commentCount : titles[this.panel] || ''
            },
            get hint() {
                if (this.finished || this.percent >= 99.5) return 'Глава прочитана'
                if (this.percent < 1) return 'Чтение · ' + data.minutes + ' мин'
                return 'Прочитано ' + Math.round(this.percent) + '%'
            },
            init() {
                if (new URLSearchParams(location.hash.slice(1)).has('comments') && !data.preview) {
                    history.replaceState(history.state, '', location.pathname + location.search)
                    this.$nextTick(() => this.open('comments'))
                }
                if (resume !== null) history.replaceState(history.state, '', location.pathname + location.search)
                const text = this.$refs.text
                text.querySelectorAll('p').forEach(p => {
                    if (/^[—–«„“]/.test(p.textContent.trim())) p.classList.add('rv-dialogue')
                })
                text.querySelectorAll('img, .hook-mark[data-hook-body]').forEach((el, i) => {
                    if (el.matches('img') && el.closest('a')) return
                    el.tabIndex = 0
                    el.setAttribute('role','button')
                    if (el.matches('img')) {
                        if (!el.alt) el.alt = 'Открыть иллюстрацию'
                    } else el.dataset.hookIndex ||= i + 1
                    el.addEventListener('keydown', e => {
                        if (['Enter',' '].includes(e.key)) { e.preventDefault(); el.click() }
                    }, { signal })
                })
                if (!data.user) {
                    const {id, novel, title, book} = data
                    this.recent = [{id, novel, title, book}, ...recentChapters().filter(row => row.id !== id)].slice(0, 12)
                    put(recentKey, JSON.stringify(this.recent))
                } else {
                    on(document, 'selectionchange', () => {
                        clearTimeout(selectionTimer)
                        selectionTimer = setTimeout(() => this.checkSelection(), 160)
                    })
                }
                on(document, 'fullscreenchange', () => { this.full = !!document.fullscreenElement })
                on(document, 'visibilitychange', () => { if (document.hidden) this.flush() })
                on(window, 'pagehide', () => this.flush())
                on(document, 'livewire:navigate', () => this.flush())
                const cancelRestore = () => { restoring = false; restoreUntil = 0 }
                for (const type of ['pointerdown','wheel','touchstart','keydown']) on(window, type, cancelRestore)
                this.styleText()
                this.$nextTick(() => {
                    if (signal.aborted) return
                    this.resize()
                    restoreUntil = performance.now() + 3500
                    observer = new ResizeObserver(() => {
                        if (restoreUntil > performance.now()) this.go(initial)
                        this.measure()
                    })
                    observer.observe(this.$refs.stage)
                    this.go(initial)
                    requestAnimationFrame(() => {
                        if (signal.aborted) return
                        if (restoring) this.go(initial)
                        this.measure()
                        restoring = false
                    })
                })
            },
            destroy() {
                listeners.abort()
                observer?.disconnect()
                clearTimeout(notification)
                clearTimeout(idle)
                clearTimeout(selectionTimer)
                cancelAnimationFrame(frame)
                this.flush()
            },
            notice(text) {
                this.message = text
                clearTimeout(notification)
                notification = setTimeout(() => { this.message = '' }, 3400)
            },
            async request(url, body, keepalive = false) {
                const response = await fetch(url, {
                    method: body === undefined ? 'GET' : 'POST',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: JSON.stringify(body), keepalive, signal: keepalive ? undefined : signal,
                })
                const result = await response.json().catch(() => null)
                if (response.status === 401 || response.status === 419) throw Error('Войдите в аккаунт и повторите действие.')
                if (!response.ok || !result) throw Error(result?.error || (response.status === 422 ? 'Проверьте введённый текст.' : 'Не удалось сохранить. Повторите попытку.'))
                return result
            },
            chapter(endpoint, body) { return this.request(data.api + '/chapter/' + data.id + '/' + endpoint, body) },
            historyUrl(row) { return data.base + '/' + row.novel + '/chapter/' + row.id },
            clearHistory() { this.recent = []; put(recentKey,'[]'); this.notice('Список очищен. Позиции чтения сохранены.') },
            readState(id, value) {
                const p = data.user ? value : Number(get('read_percent_' + id)) || 0
                return p > 90 ? 'Прочитано' : p > 0 ? Math.round(p) + '%' : ''
            },
            measure() {
                const max = dimensions()
                this.scrollable = max > 2
                this.percent = this.scrollable ? clamp(scrollY * 100 / max, 0, 100) : this.finished ? 100 : 0
                if (this.panel !== 'toc') this.target = Math.round(this.percent)
                previousY = scrollY
                this.schedulePlacement()
            },
            seek() {
                const target = this.target
                if (!this.pinned) this.close()
                this.go(target)
            },
            go(p, smooth = false) {
                scroll(dimensions() * clamp(p, 0, 100) / 100, smooth)
            },
            track() {
                if (signal.aborted || this.panel || document.hidden) return
                const moved = Math.abs(scrollY - previousY) > .1
                this.measure()
                if (!moved || !this.scrollable || restoring) return
                restoreUntil = 0
                this.selection = ''
                this.moving = true
                clearTimeout(idle)
                idle = setTimeout(() => { this.moving = false; this.schedulePlacement() }, 210)
                if (!this.finished || this.percent > 90) this.queue(this.percent)
            },
            queue(percent) {
                pending = Math.round(clamp(percent, 0, 100) * 100) / 100
                if (!data.user) {
                    put(localKey,pending)
                    this.finished = pending > 90
                    pending = undefined
                    return
                }
                clearTimeout(timer)
                timer = setTimeout(() => this.flush(), 550)
            },
            async flush() {
                clearTimeout(timer)
                if (pending === undefined || sendingProgress) return
                const percent = pending
                pending = undefined
                sendingProgress = true
                try {
                    const result = await this.request(data.save, {novel_id:data.novel,chapter_id:data.id,percent},true)
                    if (result.status !== 'saved') throw Error()
                    this.finished = percent > 90
                    this.saveError = false
                } catch {
                    this.saveError = true
                    if (pending === undefined) pending = percent
                    this.notice('Позиция не сохранена. Проверьте соединение.')
                } finally {
                    sendingProgress = false
                    if (pending !== undefined && !this.saveError) this.flush()
                }
            },
            async finish() {
                if (this.saving || this.finished) return
                this.saving = true
                if (!this.saveError) this.queue(100)
                await this.flush()
                this.saving = false
            },
            async bookmark() {
                if (this.bookmarkBusy) return
                this.bookmarkBusy = true
                const percent = this.percent
                try {
                    const result = await this.chapter('bookmark', { percent })
                    this.saved = result.bookmarked
                    this.mark = percent
                    this.notice(this.saved ? 'Закладка добавлена · ' + Math.round(percent) + '%' : 'Закладка удалена')
                } catch (e) { this.notice(e.message) }
                finally { this.bookmarkBusy = false }
            },
            // Avoid laying the companion or a jump button over a line of prose.
            schedulePlacement() {
                cancelAnimationFrame(frame)
                frame = requestAnimationFrame(() => {
                    if (signal.aborted || this.quiet || innerWidth <= 760 || this.moving) return
                    const {text,guide,up,down,end} = this.$refs
                    const lines = []
                    const range = document.createRange()
                    for (const el of text.children) {
                        const rect = el.getBoundingClientRect()
                        if (rect.top > innerHeight) break
                        if (rect.bottom < 0) continue
                        range.selectNodeContents(el)
                        lines.push(...range.getClientRects())
                        if (el.tagName === 'IMG') lines.push(rect)
                    }
                    lines.push(end.getBoundingClientRect())
                    const covers = box => lines.some(r => r.right > box.left-4 && r.left < box.right+4 &&
                        r.bottom > box.top-3 && r.top < box.bottom+3)
                    for (const el of [up,down]) {
                        el.classList.remove('rv-outside')
                        if (el.offsetWidth && covers(el.getBoundingClientRect())) el.classList.add('rv-outside')
                    }
                    guide.classList.remove('rv-outside')
                    guide.style.bottom = ''
                    if (guide.offsetWidth && [...guide.querySelectorAll('button:first-child,img,span')].some(el => covers(el.getBoundingClientRect()))) {
                        guide.classList.add('rv-outside')
                        if (down.offsetWidth && down.classList.contains('rv-outside')) guide.style.bottom = 'calc(var(--foot) + 70px)'
                    }
                })
            },
            styleText() {
                const style = this.$root.style
                for (const key of Object.keys(limits)) style.setProperty('--rv-' + key, this[key] + (['size','width'].includes(key) ? 'px' : ''))
            },
            reflow(change) {
                const pos = this.percent
                const text = this.$refs.text
                const anchor = [...text.children].find(el => el.getBoundingClientRect().bottom > 66)
                const before = anchor?.getBoundingClientRect().top
                change()
                this.styleText()
                this.$nextTick(() => {
                    if (signal.aborted) return
                    if (pos < .5 || pos > 99.5 || !anchor) this.go(pos)
                    else scroll(scrollY + anchor.getBoundingClientRect().top - before)
                    this.measure()
                })
            },
            atLimit(key, dir) { return dir < 0 ? this[key] <= limits[key][2] : this[key] >= limits[key][3] },
            adjust(key, dir) {
                const [storage,,min,max,step] = limits[key]
                this.reflow(() => {
                    this[key] = clamp(+(this[key] + dir * step).toFixed(1), min, max)
                    put(storage,this[key])
                })
            },
            displayValue(key) { return ['size','width'].includes(key) ? this[key] + ' px' : this[key].toFixed(1).replace('.',',') },
            setFace(face) { this.reflow(() => { this.face = face; put('ru_face',face) }) },
            setPaper(theme) { this.theme = theme; put('reader_paper',theme) },
            defaults() {
                this.reflow(() => {
                    for (const [key, [storage,value]] of Object.entries(limits)) { this[key] = value; put(storage,value) }
                    this.face = 'sans'
                    put('ru_face','sans')
                    this.setPaper('auto')
                })
                this.notice('Стандартное оформление восстановлено')
            },
            toggleGuide() {
                this.guide = !this.guide
                put('ru_guide',this.guide ? 'on' : 'off')
                this.schedulePlacement()
            },
            async fullscreen() {
                try {
                    if (document.fullscreenElement) await document.exitFullscreen()
                    else await document.documentElement.requestFullscreen()
                    this.close()
                } catch { this.notice('Браузер не разрешил полноэкранный режим.') }
            },
            focusMode(on) {
                this.close()
                this.quiet = on
                this.resize()
                if (on) this.notice('Нажмите на текст, чтобы вернуть панели')
            },
            resize() {
                const shouldPin = wide.matches && get('reader_immersive') === '0' && !this.quiet
                if (shouldPin !== this.pinned) {
                    const toc = this.$refs.toc
                    if (toc.open) toc.close()
                    if (this.panel === 'toc') this.panel = ''
                    this.pinned = shouldPin
                    if (this.pinned) { toc.show(); this.showCurrent() }
                }
                this.measure()
            },
            toggleToc() {
                if (this.pinned) this.pin(false)
                else if (this.panel === 'toc') this.close()
                else this.open('toc')
            },
            pin(reopen = true) {
                const wasPinned = this.pinned
                this.close()
                this.reflow(() => {
                    put('reader_immersive',wasPinned ? '1' : '0')
                    this.resize()
                    if (wasPinned && reopen) this.open('toc')
                })
            },
            matches(el) {
                const q = this.query.trim().toLowerCase()
                if (!q) return true
                return /^\d+$/.test(q) ? Number(el.dataset.index) === Number(q) : el.dataset.name.toLowerCase().includes(q)
            },
            hasResults() { return [...this.$refs.list.querySelectorAll('[data-index]')].some(row => this.matches(row)) },
            showCurrent() {
                this.query = ''
                this.$nextTick(() => {
                    const list = this.$refs.list
                    const current = list.querySelector('[aria-current]')
                    if (current) list.scrollTop += current.getBoundingClientRect().top - list.getBoundingClientRect().top - list.clientHeight / 2 + current.offsetHeight / 2
                })
            },
            open(name) {
                if (name === 'toc' && this.pinned) return this.showCurrent()
                this.backPanel = this.panel === 'settings'
                this.panel = name
                this.message = ''
                this.selection = ''
                this.quiet = false
                const dialog = name === 'toc' ? this.$refs.toc : this.$refs.drawer
                this.$nextTick(() => {
                    if (signal.aborted || this.panel !== name) return
                    if (!dialog.open) dialog.showModal()
                    this.$refs.panelScroll.scrollTop = 0
                    if (name === 'toc') this.showCurrent()
                    if (name === 'comments') this.$dispatch('load-discussion')
                })
            },
            close() {
                if (this.$refs.drawer.open) this.$refs.drawer.close()
                if (!this.pinned && this.$refs.toc.open) this.$refs.toc.close()
                if (['typo','report','beta'].includes(this.panel)) { this.feedback = ''; this.reason = '' }
                this.panel = ''
                this.message = ''
                this.backPanel = false
                this.measure()
            },
            keys(e) {
                if (e.altKey || e.ctrlKey || e.metaKey || e.defaultPrevented || e.repeat) return
                if (this.panel) return // Escape is handled by the active native dialog.
                if (e.key === 'Escape') {
                    if (this.quiet) this.focusMode(false)
                    else if (this.pinned) this.pin(false)
                    return
                }
                if (e.target.closest('input,textarea,select,[contenteditable=true]') || window.getSelection()?.toString()) return
                const action = {
                    ArrowLeft: () => this.$root.querySelector('[rel=prev]')?.click(),
                    ArrowRight: () => this.$root.querySelector('[rel=next]')?.click(),
                    KeyF: () => this.focusMode(!this.quiet),
                    KeyT: () => this.toggleToc(),
                    KeyS: () => this.open('settings'),
                    KeyC: () => this.open(data.preview ? 'beta' : 'comments'),
                }[e.code]
                if (e.key === '?') this.open('help')
                else if (action) { e.preventDefault(); action() }
            },
            interact(e) {
                if (window.getSelection()?.toString()) return
                const hook = e.target.closest('.hook-mark[data-hook-body]')
                if (hook) {
                    e.preventDefault()
                    this.noteLabel = hook.textContent.trim()
                    this.noteBody = hook.dataset.hookBody
                    return this.open('note')
                }
                if (e.target.closest('a,button,summary,video,audio,iframe')) return
                if (e.target.matches('img')) return this.preview(e.target.src)
                this.focusMode(!this.quiet)
            },
            preview(src) { this.picture = src; this.zoom = false; this.open('image') },
            async copyLink() {
                const url = location.origin + location.pathname
                try { await navigator.clipboard.writeText(url); this.notice('Ссылка скопирована') }
                catch { window.prompt('Ссылка на главу',url) }
            },
            checkSelection() {
                const sel = window.getSelection()
                this.selection = ''
                if (this.panel || !sel?.rangeCount || !sel.toString().trim()) return
                const range = sel.getRangeAt(0)
                if (!this.$refs.text.contains(range.commonAncestorContainer)) return
                const text = sel.toString().trim()
                if (text.length > 500) return this.notice('Выделите фрагмент до 500 знаков.')
                const rect = range.getBoundingClientRect()
                this.bubbleX = clamp(rect.left + rect.width / 2, 113, innerWidth - 113)
                this.bubbleY = clamp(rect.top > 126 ? rect.top - 48 : rect.bottom + 8, 70, innerHeight - 106)
                this.selection = text
            },
            correct() {
                this.fragment = this.selection
                window.getSelection()?.removeAllRanges()
                this.open('typo')
            },
            async submitForm() {
                if (this.busy) return
                const name = this.panel
                const [endpoint, body, success] = {
                    typo: ['error', {selected_text:this.fragment,suggestion:this.feedback.trim()}, 'Исправление отправлено на проверку'],
                    report: ['complaint', {reason:this.reason,details:this.feedback.trim()}, 'Жалоба отправлена'],
                    beta: ['beta-note', {content:this.feedback.trim()}, 'Заметка отправлена автору'],
                }[name]
                this.busy = true
                try {
                    await this.chapter(endpoint,body)
                    if (this.panel === name) this.close()
                    this.notice(success)
                } catch (e) { this.notice(e.message) }
                finally { this.busy = false }
            },
        }
    }
})()
