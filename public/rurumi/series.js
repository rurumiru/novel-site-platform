window.seriesPage = function (book, guest, saved, count) {
    const perPage = 20
    let rows = [], matches = []
    const normalize = s => s.trim().toLocaleLowerCase('ru').replaceAll('ё', 'е')
    return {
        saved, count, book, added: {}, resume:null, search:false, q:'', unread:false, reverse:false, page:1, pages:1,
        init() {
            this.$nextTick(() => {
                if (!this.$refs.volumes) return
                rows = Array.from(this.$refs.volumes.querySelectorAll('.series-episode'))
                if (guest) {
                    try {
                        const recent = JSON.parse(localStorage.getItem('rurumi.recent') || '[]')
                        const last = recent.find(item => item.novel === book)
                        for (const row of rows) {
                            const id = Number(row.dataset.id)
                            const progress = Number(localStorage.getItem('read_percent_' + id))
                            if (progress>0 && progress<=100) row.dataset.progress = progress
                            if (id === last?.id) {
                                row.setAttribute('aria-current', 'step')
                                this.resume = row.querySelector('a')
                            }
                        }
                    } catch { /* Local history may be disabled. */ }
                }
                for (const row of rows) {
                    const read = Number(row.dataset.progress)
                    row.querySelector('.series-progress').textContent = read > 90 ? 'Прочитано' : read > 0 ? Math.round(read)+'%' : ''
                }
                const current = rows.findIndex(row => row.hasAttribute('aria-current'))
                this.refresh(current < 0 ? 1 : Math.floor(current/perPage)+1)
            })
        },
        get pageNumbers() {
            const start = Math.max(1, Math.min(this.page-2, this.pages-4))
            return Array.from({length:Math.min(5,this.pages)}, (_,i)=>i+start)
        },
        refresh(page = 1) {
            const q = normalize(this.q)
            matches = rows.filter(({dataset:r}) => (!this.unread || Number(r.progress)<=90)
                && (!q || (/^\d+$/.test(q) ? r.number===q : normalize(r.title).includes(q))))
            if (this.reverse) matches.reverse()
            this.pages = Math.ceil(matches.length/perPage)
            this.toPage(page,false)
        },
        toPage(page,scroll=true) {
            this.page = Math.max(1,Math.min(page,this.pages))
            const visible = new Set(matches.slice((this.page-1)*perPage,this.page*perPage))
            for (const row of rows) row.hidden = !visible.has(row)
            for (const group of this.$refs.volumes.children) {
                group.hidden = !group.querySelector('.series-episode:not([hidden])')
            }
            if (scroll) this.$root.querySelector('#chapters').scrollIntoView({block:'start'})
        }
    }
}
