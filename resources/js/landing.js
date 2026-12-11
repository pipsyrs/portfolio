import { preloadRecaptcha, recaptchaToken } from './recaptcha.js'

// Progressive enhancements for the public landing page. Every feature works without JS:
// links still navigate, sections are visible, and the theme defaults to dark.
const root = document.documentElement
const $ = (selector, scope = document) => scope.querySelector(selector)
const $$ = (selector, scope = document) => [...scope.querySelectorAll(selector)]
const reducedMotion = () => matchMedia('(prefers-reduced-motion: reduce)').matches
const THEME_KEY = 'landing-theme'
const THEME_COLORS = { dark: '#06080d', light: '#f6f7fb' }

/** Run a DOM update inside a View Transition (class names pick the CSS animation), or plainly. */
function withTransition(name, update) {
    if (!document.startViewTransition || reducedMotion()) {
        update()
        return null
    }
    root.classList.add(name)
    const transition = document.startViewTransition(update)
    transition.finished.finally(() => root.classList.remove(name))
    return transition
}

/* ───────── Theme ───────── */

function syncThemeToggles() {
    const dark = root.classList.contains('dark')
    $$('[data-theme-toggle]').forEach((button) => button.setAttribute('aria-pressed', String(dark)))
    const meta = $('meta[name="theme-color"]')
    if (meta) meta.content = dark ? THEME_COLORS.dark : THEME_COLORS.light
}

function setTheme(dark, origin) {
    const apply = () => {
        root.classList.toggle('dark', dark)
        syncThemeToggles()
    }
    try { localStorage.setItem(THEME_KEY, dark ? 'dark' : 'light') } catch {}

    const transition = withTransition('vt-theme', apply)
    if (transition) {
        // The new theme grows as a circle from the toggle.
        const x = origin?.x ?? innerWidth / 2
        const y = origin?.y ?? 0
        const radius = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y))
        transition.ready.then(() => root.animate(
            { clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${radius}px at ${x}px ${y}px)`] },
            { duration: 600, easing: 'cubic-bezier(.2, .7, .2, 1)', pseudoElement: '::view-transition-new(root)' },
        )).catch(() => {})
    } else if (!reducedMotion()) {
        // No View Transitions: let colours ease for a moment instead of snapping.
        root.classList.add('theme-fade')
        setTimeout(() => root.classList.remove('theme-fade'), 400)
    }
}

/* ───────── Language switch without reload ───────── */

const pages = new Map()
let currentPath = location.pathname

/** Fetch a page once; reused for hover prefetch and the actual switch. */
function loadPage(url) {
    if (!pages.has(url)) {
        const request = fetch(url, { headers: { Accept: 'text/html' }, credentials: 'same-origin' })
            .then((response) => {
                if (!response.ok || !response.headers.get('content-type')?.includes('text/html')) throw new Error(String(response.status))
                return response.text().then((html) => ({ html, url: response.url }))
            })
        request.catch(() => pages.delete(url))
        pages.set(url, request)
    }
    return pages.get(url)
}

async function switchPage(url, { push = true, focusLocale = null } = {}) {
    let page
    try {
        page = await loadPage(url)
    } catch {
        location.href = url // fall back to a normal navigation
        return
    }

    const next = new DOMParser().parseFromString(page.html, 'text/html')
    if (!next.body || !$('[data-header]', next)) {
        location.href = url
        return
    }
    const scroll = window.scrollY

    const swap = () => {
        const marqueeAt = marqueeOffset()
        root.lang = next.documentElement.lang
        document.title = next.title
        $$('[data-head]', document.head).forEach((el) => el.remove())
        document.head.append(...$$('[data-head]', next.head).map((el) => document.importNode(el, true)))

        // Sections already seen should not animate in again.
        $$('.reveal', next.body).forEach((el) => el.classList.add('is-visible'))
        document.body.replaceChildren(...[...next.body.childNodes].map((node) => document.importNode(node, true)))
        document.body.style.overflow = ''

        if (push) history.pushState({ landing: true }, '', page.url + location.hash)
        currentPath = location.pathname
        initPage(marqueeAt)
        window.scrollTo(0, scroll)

        if (focusLocale) $(`[data-locale-group="${focusLocale.group}"] [hreflang="${focusLocale.lang}"]`)?.focus({ preventScroll: true })
    }

    const transition = withTransition('vt-lang', swap)
    if (!transition && !reducedMotion()) {
        document.body.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 280, easing: 'ease-out' })
    }
    window.gtag?.('event', 'page_view', { page_location: page.url, page_title: next.title, language: next.documentElement.lang })
}

window.addEventListener('popstate', () => {
    if (location.pathname !== currentPath) switchPage(location.href, { push: false })
})

/* ───────── Motion ───────── */

/** Count a stat like "40+" or "99.9%" up from zero; the final text is already in the HTML. */
function countUp(el) {
    const match = el.textContent.trim().match(/^(\D*)(\d+(?:[.,]\d+)?)(.*)$/)
    // Skip grouped thousands ("1,200" / "1.200"): ambiguous with decimals across locales.
    if (!match || /[.,]\d{3}$/.test(match[2]) || reducedMotion()) return
    const [, prefix, number, suffix] = match
    const separator = number.includes(',') ? ',' : '.'
    const decimals = number.split(separator)[1]?.length ?? 0
    const target = parseFloat(number.replace(',', '.'))
    const duration = 1400
    const start = performance.now()
    const step = (now) => {
        const t = Math.min((now - start) / duration, 1)
        const value = (target * (1 - (1 - t) ** 3)).toFixed(decimals).replace('.', separator)
        el.textContent = prefix + value + suffix
        if (t < 1) requestAnimationFrame(step)
    }
    requestAnimationFrame(step)
}

const finePointer = matchMedia('(hover: hover) and (pointer: fine)')
let pointerFrame = 0

// Hover cards get a spotlight at the pointer; [data-tilt] leans towards it.
document.addEventListener('pointermove', (event) => {
    if (!finePointer.matches || pointerFrame) return
    pointerFrame = requestAnimationFrame(() => {
        pointerFrame = 0
        const card = event.target.closest?.('.card-hover, [data-tilt]')
        if (!card) return
        const rect = card.getBoundingClientRect()
        const x = (event.clientX - rect.left) / rect.width
        const y = (event.clientY - rect.top) / rect.height
        card.style.setProperty('--mx', `${x * 100}%`)
        card.style.setProperty('--my', `${y * 100}%`)
        if (card.matches('[data-tilt]') && !reducedMotion()) {
            card.classList.add('is-tilting')
            card.style.setProperty('--rx', `${(0.5 - y) * 8}deg`)
            card.style.setProperty('--ry', `${(x - 0.5) * 10}deg`)
        }
    })
}, { passive: true })

document.addEventListener('pointerout', (event) => {
    const card = event.target.closest?.('[data-tilt]')
    if (!card || card.contains(event.relatedTarget)) return
    card.classList.remove('is-tilting')
    card.style.removeProperty('--rx')
    card.style.removeProperty('--ry')
}, { passive: true })

/* ───────── Tech marquee ───────── */

const MARQUEE_SPEED = 20 // px per second

const marqueeAnimation = () => $('[data-marquee] .marquee-track')?.getAnimations()[0]

/** How far (ms) into its current loop the marquee is, so a page swap can resume it there. */
function marqueeOffset() {
    const animation = marqueeAnimation()
    if (animation?.currentTime == null) return undefined
    return animation.currentTime % animation.effect.getComputedTiming().duration
}

/**
 * Repeats the chips until each group is at least as wide as the strip, so the loop never shows
 * an empty gap on wide screens, and keeps the speed constant whatever the track length.
 */
function fitMarquee(offset = marqueeOffset()) {
    const marquee = $('[data-marquee]')
    const [first, second] = marquee ? $$('[data-marquee-group]', marquee) : []
    if (!second) return

    first.dataset.size ??= String(first.children.length)
    const set = [...first.children].slice(0, Number(first.dataset.size))
    const count = first.children.length
    for (let i = 0; set.length && i < 50 && first.offsetWidth < marquee.clientWidth; i++) {
        first.append(...set.map((chip) => chip.cloneNode(true)))
    }
    if (first.children.length !== count) second.replaceChildren(...[...first.children].map((chip) => chip.cloneNode(true)))

    const duration = Math.max(first.offsetWidth / MARQUEE_SPEED, 1) * 1000
    first.parentElement.style.animationDuration = `${duration}ms`
    const animation = marqueeAnimation()
    if (animation && offset != null) animation.currentTime = offset % duration
}

let marqueeFrame = 0
window.addEventListener('resize', () => {
    marqueeFrame ||= requestAnimationFrame(() => { marqueeFrame = 0; fitMarquee() })
}, { passive: true })
document.fonts?.ready.then(() => fitMarquee())

/* ───────── Per-page setup (runs again after a language swap) ───────── */

let observers = []

function updateHeader() {
    $('[data-header]')?.toggleAttribute('data-scrolled', window.scrollY > 12)
}

/** @param {number} [marqueeAt] loop offset (ms) the marquee resumes from after a page swap */
function initPage(marqueeAt) {
    observers.forEach((observer) => observer.disconnect())
    observers = []
    updateHeader()
    syncThemeToggles()
    fitMarquee(marqueeAt)

    const revealed = $$('.reveal:not(.is-visible)')
    if (!('IntersectionObserver' in window)) {
        revealed.forEach((el) => el.classList.add('is-visible'))
        return
    }

    const reveal = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible')
                $$('[data-count]', entry.target).forEach(countUp)
                reveal.unobserve(entry.target)
            }
        }
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 })
    revealed.forEach((el) => reveal.observe(el))

    // Highlight the nav link of the section in view.
    const links = new Map($$('[data-nav-link]').map((a) => [a.hash.slice(1), a]))
    const spy = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue
            links.forEach((a) => a.removeAttribute('aria-current'))
            links.get(entry.target.id)?.setAttribute('aria-current', 'true')
        }
    }, { rootMargin: '-45% 0px -50% 0px' })
    links.forEach((_, id) => { const section = document.getElementById(id); if (section) spy.observe(section) })

    observers = [reveal, spy]
}

/* ───────── Mobile menu ───────── */

function setMenu(open) {
    const button = $('[data-menu-button]')
    const menu = $('[data-menu]')
    if (!button || !menu) return
    button.setAttribute('aria-expanded', String(open))
    button.setAttribute('aria-label', open ? button.dataset.labelClose : button.dataset.labelOpen)
    menu.hidden = !open
    document.body.style.overflow = open ? 'hidden' : ''
}

/* ───────── File viewer: files open in a modal; links still work without JS ───────── */

function openViewer(link) {
    const viewer = $('[data-viewer]')
    if (typeof viewer?.showModal !== 'function') return false

    const url = link.href
    const title = link.dataset.title || link.textContent.trim()
    const pdf = /\.pdf$/i.test(new URL(url, location.href).pathname)
    const media = pdf
        ? Object.assign(document.createElement('iframe'), { src: url, title })
        : Object.assign(document.createElement('img'), { src: url, alt: title, decoding: 'async' })

    viewer.dataset.kind = pdf ? 'pdf' : 'image'
    $('[data-viewer-title]', viewer).textContent = title
    $('[data-viewer-download]', viewer).href = url
    $('[data-viewer-body]', viewer).replaceChildren(media)
    viewer.showModal()
    return true
}

// Unload the file when the viewer closes (Esc, close button or backdrop); 'close' does not bubble.
document.addEventListener('close', (event) => {
    if (event.target.matches?.('[data-viewer]')) $('[data-viewer-body]', event.target).replaceChildren()
}, true)

/* ───────── Event delegation (survives page swaps) ───────── */

document.addEventListener('click', (event) => {
    const target = event.target.closest('a, button, [data-viewer]')
    if (!target) return

    if (target.matches('[data-locale-link]')) {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return
        event.preventDefault()
        if (target.getAttribute('aria-current') === 'true') return
        setMenu(false)
        const group = target.closest('[data-locale-group]')?.dataset.localeGroup
        switchPage(target.href, { focusLocale: group ? { group, lang: target.hreflang } : null })
        return
    }

    if (target.matches('[data-theme-toggle]')) {
        const rect = target.getBoundingClientRect()
        setTheme(!root.classList.contains('dark'), { x: rect.left + rect.width / 2, y: rect.top + rect.height / 2 })
        return
    }

    // Error pages: previous page when there is one, else home.
    if (target.matches('[data-back]')) {
        if (history.length > 1) history.back()
        else location.assign(target.dataset.back)
        return
    }

    if (target.matches('[data-menu-button]')) {
        setMenu(target.getAttribute('aria-expanded') !== 'true')
        return
    }
    if (target.matches('a') && target.closest('[data-menu]')) setMenu(false)

    if (target.matches('[data-filter]')) {
        const value = target.dataset.filter
        $$('[data-filter]').forEach((b) => b.setAttribute('aria-pressed', String(b === target)))
        $$('[data-category]').forEach((card) => { card.hidden = value !== 'all' && card.dataset.category !== value })
        return
    }

    if (target.matches('[data-view-file]')) {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return
        if (openViewer(target)) event.preventDefault()
        return
    }
    // A click on the backdrop (the dialog itself, outside its panel) closes it.
    if (target.matches('[data-viewer]') && event.target === target) target.close()
})

/* ───────── Contact form: sent in place; a plain POST still works without JS ───────── */

function showFormErrors(form, errors = {}) {
    $$('[data-field]', form).forEach((wrap) => {
        const message = errors[wrap.dataset.field] ?? ''
        $('[data-error]', wrap).textContent = message
        const input = $('input, textarea', wrap)
        if (message) input.setAttribute('aria-invalid', 'true')
        else input.removeAttribute('aria-invalid')
    })
}

document.addEventListener('submit', async (event) => {
    const form = event.target.closest('[data-contact-form]')
    if (!form) return
    event.preventDefault()
    if (form.getAttribute('aria-busy') === 'true') return

    const status = $('[data-form-status]', form)
    const label = $('[data-submit-label]', form)
    const idle = label.textContent
    const setStatus = (text, state) => {
        status.textContent = text
        if (state) status.dataset.state = state
        else delete status.dataset.state
    }

    form.setAttribute('aria-busy', 'true')
    label.textContent = form.dataset.sending
    setStatus('', null)
    showFormErrors(form)

    try {
        const body = new FormData(form)
        body.set('recaptcha_token', await recaptchaToken(form.dataset.recaptcha, 'contact'))
        const response = await fetch(form.action, {
            method: 'POST',
            body,
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        })
        const data = await response.json().catch(() => ({}))
        if (response.ok) {
            form.reset()
            setStatus(data.message, 'ok')
        } else if (response.status === 422) {
            showFormErrors(form, data.errors)
            setStatus(form.dataset.invalid, 'error')
            $('[aria-invalid="true"]', form)?.focus()
        } else {
            setStatus(response.status === 429 ? form.dataset.throttled : (data.errors?.form ?? form.dataset.failed), 'error')
        }
    } catch {
        setStatus(form.dataset.failed, 'error')
    } finally {
        form.removeAttribute('aria-busy')
        label.textContent = idle
    }
})

// reCAPTCHA loads once a visitor starts filling in the contact form, not with the page.
document.addEventListener('focusin', (event) => {
    const form = event.target.closest?.('[data-contact-form]')
    if (form) preloadRecaptcha(form.dataset.recaptcha)
})

// Prefetch the other language on intent, so the switch feels instant.
for (const type of ['pointerenter', 'focusin', 'touchstart']) {
    document.addEventListener(type, (event) => {
        const link = event.target.closest?.('[data-locale-link]:not([aria-current])')
        if (link) loadPage(link.href).catch(() => {})
    }, { capture: true, passive: true })
}

document.addEventListener('keydown', (event) => {
    const menu = $('[data-menu]')
    if (event.key === 'Escape' && menu && !menu.hidden) {
        setMenu(false)
        $('[data-menu-button]')?.focus()
    }
})

window.addEventListener('scroll', updateHeader, { passive: true })
matchMedia('(min-width: 1024px)').addEventListener('change', (e) => e.matches && setMenu(false))
history.replaceState({ landing: true }, '')
initPage()
