window.bookDiscussion = function () {
    return {
        writing: false, expanded: false, exceptions: [], status: '',
        visible(id) { return this.expanded !== this.exceptions.includes(id) },
        toggle(id) {
            this.exceptions = this.exceptions.includes(id)
                ? this.exceptions.filter(value => value !== id) : [...this.exceptions, id]
        },
        topOfFeed() {
            this.exceptions = []
            this.$nextTick(() => this.$root.scrollIntoView({block:'start'}))
        },
        async compose() {
            if (this.$wire.replyId || this.$wire.reportId) await this.$wire.cancelAction()
            this.writing = true
            this.focusComposer()
        },
        focusComposer() {
            this.$nextTick(() => requestAnimationFrame(() => {
                const input = this.$root.querySelector('.talk-editor textarea')
                input?.focus({preventScroll:true})
                input?.scrollIntoView({block:'center'})
            }))
        },
        flash(text) {
            this.status = text
            clearTimeout(this.timer)
            this.timer = setTimeout(() => this.status = '', 3500)
        },
        showPosted({id, root}) {
            this.writing = false
            if (root && !this.visible(root)) this.toggle(root)
            this.$nextTick(() => requestAnimationFrame(() => {
                const message = this.$root.querySelector('#comment-' + id)
                message?.scrollIntoView({block:'center'})
                message?.classList.add('talk-new')
                setTimeout(() => message?.classList.remove('talk-new'), 2500)
            }))
        },
        wrap(tag) {
            const field = this.$root.querySelector('.talk-editor textarea')
            if (!field) return
            const start = field.selectionStart, end = field.selectionEnd
            const left = '<'+tag+'>'
            const right = '</'+tag+'>'
            const insert = left + field.value.slice(start, end) + right
            if (field.value.length + left.length + right.length > field.maxLength) return this.flash('Превышен лимит символов')
            field.setRangeText(insert, start, end)
            field.dispatchEvent(new Event('input',{bubbles:true}))
            field.focus()
            field.setSelectionRange(start + left.length, end + left.length)
        },
    }
}
