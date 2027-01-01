window.bookLookup = (endpoint, initial = null) => ({
    term:'', items:[], selected:initial, cursor:-1, active:false, busy:false, failed:false,
    search() {
        clearTimeout(this.timer)
        this.controller?.abort()
        this.cursor = -1
        this.active = true
        this.failed = false
        this.busy = true
        this.items = []
        const url = new URL(endpoint)
        url.searchParams.set('q',this.term.trim())
        const controller = new AbortController()
        this.controller = controller
        this.timer = setTimeout(async () => {
            try {
                const response = await fetch(url,{headers:{Accept:'application/json'}, signal:controller.signal})
                if (!response.ok) throw Error()
                const results = await response.json()
                if (!controller.signal.aborted) this.items = results
            } catch {
                if (!controller.signal.aborted) this.failed = true
            } finally {
                if (!controller.signal.aborted) this.busy = false
            }
        },190)
    },
    step(direction) {
        if (!this.active) return this.search()
        if (!this.items.length) return
        this.cursor = this.cursor < 0 && direction < 0
            ? this.items.length - 1
            : (this.cursor + direction + this.items.length) % this.items.length
        this.$nextTick(() => this.$refs.matches?.querySelectorAll('.lookup-hit')[this.cursor]?.scrollIntoView({block:'nearest'}))
    },
    choose(item) {
        if (!item) return
        this.selected = item
        this.term = ''
        this.closeResults()
    },
    closeResults() {
        this.active = false
        this.cursor = -1
        this.controller?.abort()
        clearTimeout(this.timer)
    },
    destroy() { this.closeResults() }
})
