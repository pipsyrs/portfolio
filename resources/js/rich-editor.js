// Rich-text editor for description fields (loaded on demand by the richEditor Alpine component).
// The server sanitises every value again; the limits here only keep the editing experience honest.
import { Editor } from '@tiptap/core'
import StarterKit from '@tiptap/starter-kit'
import TextAlign from '@tiptap/extension-text-align'
import { TableKit } from '@tiptap/extension-table'

const SAFE_URL = /^(https?:\/\/|mailto:)/i

export function createEditor({ element, content, placeholder, label, onChange, onState }) {
    const editor = new Editor({
        element,
        content: content || '',
        extensions: [
            StarterKit.configure({
                heading: { levels: [2, 3, 4] },
                link: {
                    openOnClick: false,
                    autolink: true,
                    defaultProtocol: 'https',
                    protocols: ['http', 'https', 'mailto'],
                    isAllowedUri: (url) => SAFE_URL.test(url),
                    HTMLAttributes: { rel: 'noopener noreferrer nofollow', target: '_blank' },
                },
            }),
            TextAlign.configure({ types: ['heading', 'paragraph'] }),
            TableKit.configure({ table: { resizable: false } }),
        ],
        editorProps: {
            attributes: { class: 'rich-content rich-editor-area', role: 'textbox', 'aria-multiline': 'true', 'aria-label': label || 'Description', 'data-placeholder': placeholder || '' },
        },
        onUpdate: ({ editor }) => onChange(editor.isEmpty ? '' : editor.getHTML()),
        onTransaction: ({ editor }) => onState(state(editor)),
    })
    onState(state(editor))

    return editor
}

function state(editor) {
    const is = (name, attrs) => editor.isActive(name, attrs)
    const align = ['left', 'center', 'right', 'justify'].find((a) => editor.isActive({ textAlign: a })) || 'left'

    return {
        bold: is('bold'), italic: is('italic'), underline: is('underline'), strike: is('strike'), code: is('code'),
        h2: is('heading', { level: 2 }), h3: is('heading', { level: 3 }), h4: is('heading', { level: 4 }),
        bulletList: is('bulletList'), orderedList: is('orderedList'), blockquote: is('blockquote'), codeBlock: is('codeBlock'),
        link: is('link'), table: is('table'), align,
        canUndo: editor.can().undo(), canRedo: editor.can().redo(),
    }
}

/** Toolbar actions by name: one place maps buttons to editor commands. */
export function run(editor, action, arg) {
    const chain = editor.chain().focus()
    const actions = {
        bold: () => chain.toggleBold(),
        italic: () => chain.toggleItalic(),
        underline: () => chain.toggleUnderline(),
        strike: () => chain.toggleStrike(),
        code: () => chain.toggleCode(),
        heading: () => (arg ? chain.toggleHeading({ level: arg }) : chain.setParagraph()),
        bulletList: () => chain.toggleBulletList(),
        orderedList: () => chain.toggleOrderedList(),
        blockquote: () => chain.toggleBlockquote(),
        codeBlock: () => chain.toggleCodeBlock(),
        rule: () => chain.setHorizontalRule(),
        align: () => chain.setTextAlign(arg),
        link: () => {
            const current = editor.getAttributes('link').href || 'https://'
            const url = window.prompt(arg, current)
            if (url === null) return chain
            if (url.trim() === '') return chain.extendMarkRange('link').unsetLink()
            if (!SAFE_URL.test(url.trim())) return chain

            return chain.extendMarkRange('link').setLink({ href: url.trim() })
        },
        unlink: () => chain.extendMarkRange('link').unsetLink(),
        table: () => chain.insertTable({ rows: 3, cols: 3, withHeaderRow: true }),
        addRow: () => chain.addRowAfter(),
        addColumn: () => chain.addColumnAfter(),
        deleteRow: () => chain.deleteRow(),
        deleteColumn: () => chain.deleteColumn(),
        deleteTable: () => chain.deleteTable(),
        clear: () => chain.unsetAllMarks().clearNodes(),
        undo: () => chain.undo(),
        redo: () => chain.redo(),
    }
    actions[action]?.().run()
}
