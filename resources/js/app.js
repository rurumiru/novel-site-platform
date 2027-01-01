import './bootstrap'

let app
let activeRoot

async function mountDiscovery() {
    const root = document.querySelector('[data-discovery]')
    if (!root || root === activeRoot) return
    const data = JSON.parse(root.querySelector('script').textContent)
    const [{ createApp }, { default: BookDiscovery }] = await Promise.all([
        import('vue'), import('./BookDiscovery.vue'),
    ])
    if (!root.isConnected || root === activeRoot) return
    activeRoot = root
    app = createApp(BookDiscovery, data)
    app.mount(root.querySelector('[data-app]'))
}

document.addEventListener('livewire:navigating', () => {
    app?.unmount()
    app = activeRoot = undefined
})
document.addEventListener('livewire:navigated', mountDiscovery)
mountDiscovery()

async function mountReviewStudio() {
    const form = document.querySelector('[data-review-editor],[data-blog-editor],[data-forum-editor]')
    if (!form || form.dataset.mounted) return
    form.dataset.mounted = 'true'
    try {
        const { mountReviewEditor } = await import('./review-editor')
        if (form.isConnected) mountReviewEditor(form)
    } catch (error) {
        console.error(error)
        form.querySelector('[data-state]').textContent = 'Доступен только текстовый режим. Обновите страницу.'
    }
}

document.addEventListener('livewire:navigated', mountReviewStudio)
mountReviewStudio()
