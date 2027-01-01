<script setup>
import { computed, ref, nextTick, onMounted, onUnmounted } from 'vue'

const props = defineProps({
    books: { type: Object, required: true },
    slides: { type: Array, required: true },
    shelves: { type: Array, required: true },

    catalog: { type: String, required: true },
})
const available = computed(() => props.shelves.filter(s => s.ids.length))
const current = ref(0)
const hero = computed(() => props.books[props.slides[current.value]])
const tab = ref(0)
const rail = ref()
const first = ref(true)
const last = ref(false)
const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)')
let start

function move(step) {
    current.value = (current.value + step + props.slides.length) % props.slides.length
}
function swipe(event) {
    if (!start) return
    const finger = event.changedTouches[0]
    const dx = finger.clientX - start.clientX
    if (Math.abs(dx) > Math.max(50, Math.abs(finger.clientY - start.clientY))) move(dx < 0 ? 1 : -1)
    start = null
}
function measure() {
    if (!rail.value) return
    const { scrollLeft, scrollWidth, clientWidth } = rail.value
    first.value = scrollLeft < 2
    last.value = scrollWidth - clientWidth - scrollLeft < 2
}
function scroll(direction) {
    const list = rail.value
    const step = list.children[1]?.offsetLeft - list.children[0]?.offsetLeft
    if (!step) return
    list.scrollBy({ left: direction * Math.max(1, Math.floor((list.clientWidth + 20) / step)) * step,
        behavior: reduceMotion.matches ? 'instant' : 'smooth' })
}
async function select(index) {
    tab.value = index
    await nextTick()
    rail.value.scrollLeft = 0
    measure()
}
const observer = new ResizeObserver(measure)
onMounted(() => { if (rail.value) observer.observe(rail.value) })
onUnmounted(() => observer.disconnect())
</script>

<template>
    <section class="week-pick" :class="{ 'has-panorama':hero.art }" aria-label="Книги недели" aria-roledescription="Карусель"
             @keydown.left.prevent="move(-1)" @keydown.right.prevent="move(1)"
             @touchstart.passive="start = $event.touches[0]" @touchend.passive="swipe" @touchcancel="start=null">
        <a :href="hero.url" class="week-art" :aria-label="hero.title">
            <img :key="hero.id" :src="hero.art || hero.cover" alt="" fetchpriority="high">
        </a>
        <div class="week-text" aria-live="polite" aria-atomic="true">
            <div class="week-label"><i class="fa-solid fa-crown"></i> Книги недели</div>
            <h1><a :href="hero.url">{{ hero.title }}</a></h1>
            <div class="week-meta"><a :href="hero.genreUrl">{{ hero.genre }}</a><span>{{ hero.chapters }} гл.</span><span v-if="hero.finished">Завершено</span></div>
            <p>{{ hero.description }}</p>
            <div class="week-actions">
                <a v-if="hero.read" :href="hero.read"><i class="fa-solid fa-book-open"></i> Читать</a>
                <a :href="hero.url">О книге <i class="fa-solid fa-arrow-right"></i></a>
            </div>
        </div>
        <nav v-if="slides.length>1" class="week-steps" aria-label="Книги недели">
            <button type="button" aria-label="Предыдущая книга" @click="move(-1)"><i class="fa-solid fa-angle-left"></i></button>
            <span>{{ current+1 }} <small>/ {{ slides.length }}</small></span>
            <button type="button" aria-label="Следующая книга" @click="move(1)"><i class="fa-solid fa-angle-right"></i></button>
        </nav>
    </section>
    <section v-if="available.length" class="pick-shelf" aria-label="Подборки новелл">
        <header>
            <h2>Рекомендуем</h2>
            <div class="pick-tabs">
                <button v-for="(shelf, i) of available" :key="shelf.name" type="button"
                        :aria-pressed="tab === i" @click="select(i)">{{ shelf.name }}</button>
            </div>
            <div class="pick-controls">
                <a :href="catalog">Каталог <i class="fa-solid fa-arrow-right"></i></a>
                <template v-if="!first || !last">
                    <button type="button" aria-label="Назад" :disabled="first" @click="scroll(-1)"><i class="fa-solid fa-chevron-left"></i></button>
                    <button type="button" aria-label="Вперёд" :disabled="last" @click="scroll(1)"><i class="fa-solid fa-chevron-right"></i></button>
                </template>
            </div>
        </header>
        <div ref="rail" class="pick-rail" @scroll.passive="measure">
            <a v-for="id in available[tab].ids" :key="id" :href="books[id].url" class="pick-book">
                <div><img :src="books[id].cover" alt="" loading="lazy">
                </div>
                <strong>{{ books[id].title }}</strong>
                <span><i v-if="books[id].finished" class="fa-regular fa-circle-check" title="Завершено" aria-label="Завершено"></i>{{ books[id].genre }}</span>
            </a>
        </div>
    </section>
</template>
