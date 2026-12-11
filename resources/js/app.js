import { preloadRecaptcha, recaptchaToken } from './recaptcha.js'

// UI state shared across pages. Alpine is provided by Livewire.
const THEME_KEY = 'theme'
const SIDEBAR_KEY = 'sidebar-collapsed'

function readStored(key) {
    try { return localStorage.getItem(key) } catch { return null }
}

function writeStored(key, value) {
    try { localStorage.setItem(key, value) } catch {}
}

function readTheme() {
    return readStored(THEME_KEY) || document.documentElement.dataset.theme || 'system'
}

function applyTheme(mode) {
    const dark = mode === 'dark' || (mode === 'system' && matchMedia('(prefers-color-scheme: dark)').matches)
    document.documentElement.classList.toggle('dark', dark)
    return dark
}

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine

    Alpine.store('theme', {
        mode: readTheme(),
        dark: applyTheme(readTheme()),
        set(mode) {
            this.mode = mode
            this.dark = applyTheme(mode)
            writeStored(THEME_KEY, mode)
        },
        toggle() {
            this.set(this.dark ? 'light' : 'dark')
        },
    })

    Alpine.store('sidebar', {
        collapsed: readStored(SIDEBAR_KEY) === 'true',
        init() {
            Alpine.effect(() => {
                document.documentElement.dataset.sidebar = this.collapsed ? 'collapsed' : ''
                writeStored(SIDEBAR_KEY, String(this.collapsed))
            })
        },
        toggle() { this.collapsed = !this.collapsed },
    })

    Alpine.data('multiselect', (options) => ({
        open: false,
        query: '',
        selected: [],
        options,
        get filtered() {
            const q = this.query.trim().toLowerCase()
            return q ? this.options.filter((o) => o.label.toLowerCase().includes(q)) : this.options
        },
        find(id) { return this.options.find((o) => String(o.id) === String(id)) },
        label(id) { return this.find(id)?.label ?? '' },
        color(id) { return this.find(id)?.color ?? null },
        isSelected(id) { return (this.selected || []).some((s) => String(s) === String(id)) },
        toggle(id) {
            const current = this.selected || []
            this.selected = this.isSelected(id)
                ? current.filter((s) => String(s) !== String(id))
                : [...current, id]
            this.query = ''
        },
    }))

    // Rich-text field bound to a Livewire property (sent with the next request, like wire:model).
    // Tiptap loads only on pages that use it; wire:ignore keeps Livewire from re-rendering it.
    Alpine.data('richEditor', (model, placeholder = '', label = '') => {
        let editor = null
        let run = null

        return {
            ready: false,
            state: {},
            async init() {
                const module = await import('./rich-editor.js')
                run = module.run
                editor = module.createEditor({
                    element: this.$refs.editor,
                    content: this.$wire.get(model) || '',
                    placeholder,
                    label,
                    onChange: (html) => this.$wire.set(model, html, false),
                    onState: (state) => { this.state = state },
                })
                this.ready = true
            },
            run(action, arg) {
                if (editor) run(editor, action, arg)
            },
            destroy() {
                editor?.destroy()
                editor = null
            },
        }
    })

    Alpine.store('toasts', {
        items: [],
        nextId: 1,
        push({ message, type = 'success' }) {
            const id = this.nextId++
            this.items.push({ id, message, type })
            setTimeout(() => this.dismiss(id), 3500)
        },
        dismiss(id) {
            this.items = this.items.filter((t) => t.id !== id)
        },
    })
})

// Used by the login form (livewire/auth/login).
window.recaptcha = { preload: preloadRecaptcha, token: recaptchaToken }

// Livewire events → toasts: $this->dispatch('toast', message: '...', type: 'success')
window.addEventListener('toast', (e) => window.Alpine?.store('toasts').push(e.detail))

// Settings → Appearance saved a new default theme.
window.addEventListener('theme-default', (e) => window.Alpine?.store('theme').set(e.detail.mode))

// wire:navigate swaps the document; keep the chosen theme.
document.addEventListener('livewire:navigated', () => {
    applyTheme(readTheme())
    const sidebar = window.Alpine?.store('sidebar')
    if (sidebar) document.documentElement.dataset.sidebar = sidebar.collapsed ? 'collapsed' : ''
})
matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
    if (readTheme() === 'system') window.Alpine?.store('theme').set('system')
})
