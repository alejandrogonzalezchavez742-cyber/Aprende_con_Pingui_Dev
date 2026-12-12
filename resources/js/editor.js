import { Editor, Extension } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import { Highlight } from '@tiptap/extension-highlight';
import { Image } from '@tiptap/extension-image';
import { TableKit } from '@tiptap/extension-table';
import { Placeholder } from '@tiptap/extension-placeholder';

/**
 * Alineación con CLASES (ta-*) en vez de style="": así la CSP pública
 * puede prohibir estilos en línea y el servidor solo acepta 4 clases conocidas.
 */
const ALIGNS = ['left', 'center', 'right', 'justify'];
const ClassAlign = Extension.create({
    name: 'classAlign',
    addGlobalAttributes() {
        return [{
            types: ['paragraph', 'heading'],
            attributes: {
                align: {
                    default: null,
                    parseHTML: (el) => ALIGNS.find((a) => el.classList.contains(`ta-${a}`)) ?? null,
                    renderHTML: (attrs) => (attrs.align && attrs.align !== 'left' ? { class: `ta-${attrs.align}` } : {}),
                },
            },
        }];
    },
    addCommands() {
        return {
            setAlign: (align) => ({ commands }) =>
                ['paragraph', 'heading'].map((t) => commands.updateAttributes(t, { align })).some(Boolean),
        };
    },
});

/**
 * Imagen con posición (izquierda/centro/derecha) y tamaño, guardados como clases img-*.
 * Izquierda/derecha hacen "flotar" la imagen para que el texto la rodee, como en Word.
 */
const IMG_FLOATS = ['left', 'center', 'right'];
const IMG_SIZES = ['s', 'm', 'l', 'full'];
const PinguiImage = Image.extend({
    draggable: true,
    addAttributes() {
        return {
            ...this.parent?.(),
            float: {
                default: null,
                parseHTML: (el) => IMG_FLOATS.find((f) => el.classList.contains(`img-${f}`)) ?? null,
                renderHTML: () => ({}),
            },
            size: {
                default: null,
                parseHTML: (el) => IMG_SIZES.find((z) => el.classList.contains(`img-${z}`)) ?? null,
                renderHTML: () => ({}),
            },
        };
    },
    renderHTML({ node, HTMLAttributes }) {
        const classes = [node.attrs.float && `img-${node.attrs.float}`, node.attrs.size && `img-${node.attrs.size}`].filter(Boolean);
        return ['img', { ...HTMLAttributes, class: classes.join(' ') || null }];
    },
});

const form = document.querySelector('[data-editor-form]');
if (form) {
    const input = form.querySelector('[data-editor-input]');
    const titleEl = form.querySelector('[data-title]');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const draftKey = form.dataset.draftKey;
    const saveState = form.querySelector('[data-save-state]');
    let dirty = false;

    const editor = new Editor({
        element: form.querySelector('[data-editor]'),
        content: input.value || '',
        extensions: [
            StarterKit.configure({
                heading: { levels: [2, 3, 4] },
                link: { openOnClick: false, autolink: true, protocols: ['http', 'https', 'mailto'], HTMLAttributes: { rel: 'noopener noreferrer nofollow', target: '_blank' } },
            }),
            Highlight,
            PinguiImage.configure({ allowBase64: false }),
            TableKit.configure({ table: { resizable: false } }),
            Placeholder.configure({ placeholder: 'Empieza a escribir tu lección… Usa la cinta de arriba para dar formato.' }),
            ClassAlign,
        ],
        editorProps: { attributes: { 'aria-label': 'Contenido de la publicación', spellcheck: 'true' } },
        onUpdate: () => { markDirty(); refresh(); },
        onTransaction: () => refresh(),
    });

    // ── Cinta de opciones ──
    const chain = () => editor.chain().focus();
    const actions = {
        undo: () => chain().undo().run(),
        redo: () => chain().redo().run(),
        bold: () => chain().toggleBold().run(),
        italic: () => chain().toggleItalic().run(),
        underline: () => chain().toggleUnderline().run(),
        strike: () => chain().toggleStrike().run(),
        highlight: () => chain().toggleHighlight().run(),
        code: () => chain().toggleCode().run(),
        clear: () => chain().unsetAllMarks().clearNodes().run(),
        bulletList: () => chain().toggleBulletList().run(),
        orderedList: () => chain().toggleOrderedList().run(),
        blockquote: () => chain().toggleBlockquote().run(),
        hr: () => chain().setHorizontalRule().run(),
        table: () => chain().insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run(),
        addRow: () => chain().addRowAfter().run(),
        addCol: () => chain().addColumnAfter().run(),
        delRow: () => chain().deleteRow().run(),
        delCol: () => chain().deleteColumn().run(),
        delTable: () => chain().deleteTable().run(),
        link: () => openLinkDialog(),
        imgAlt: () => {
            const alt = prompt('Texto alternativo (describe la imagen):', editor.getAttributes('image').alt || '');
            if (alt !== null) chain().updateAttributes('image', { alt }).run();
        },
        imgDelete: () => chain().deleteSelection().run(),
        image: () => imageInput.click(),
    };
    ALIGNS.forEach((a) => { actions[`align-${a}`] = () => chain().setAlign(a).run(); });
    IMG_FLOATS.forEach((f) => {
        actions[`img-${f}`] = () => {
            const current = editor.getAttributes('image');
            // al hacerla flotar sin tamaño, se pone mediana para que quepa el texto al lado
            const size = f !== 'center' && !current.size ? 'm' : current.size;
            chain().updateAttributes('image', { float: current.float === f ? null : f, size }).run();
        };
    });
    IMG_SIZES.forEach((z) => { actions[`img-${z}`] = () => chain().updateAttributes('image', { size: z }).run(); });

    form.querySelectorAll('[data-cmd]').forEach((btn) => {
        btn.addEventListener('mousedown', (e) => e.preventDefault()); // no perder la selección
        btn.addEventListener('click', () => actions[btn.dataset.cmd]?.());
    });

    const styleSelect = form.querySelector('[data-block-style]');
    styleSelect.addEventListener('change', () => {
        const v = styleSelect.value;
        if (v === 'p') chain().setParagraph().run();
        else if (v === 'pre') chain().toggleCodeBlock().run();
        else chain().setHeading({ level: Number(v) }).run();
    });

    const tableTools = form.querySelector('[data-table-tools]');
    const imageTools = form.querySelector('[data-image-tools]');
    const activeMap = {
        bold: 'bold', italic: 'italic', underline: 'underline', strike: 'strike', highlight: 'highlight',
        code: 'code', bulletList: 'bulletList', orderedList: 'orderedList', blockquote: 'blockquote', link: 'link',
    };
    function refresh() {
        for (const [cmd, name] of Object.entries(activeMap)) {
            form.querySelector(`[data-cmd="${cmd}"]`)?.setAttribute('aria-pressed', String(editor.isActive(name)));
        }
        const align = editor.getAttributes('paragraph').align || editor.getAttributes('heading').align || 'left';
        ALIGNS.forEach((a) => form.querySelector(`[data-cmd="align-${a}"]`)?.setAttribute('aria-pressed', String(a === align)));
        styleSelect.value = editor.isActive('codeBlock') ? 'pre'
            : ([2, 3, 4].find((l) => editor.isActive('heading', { level: l })) ?? 'p').toString();
        form.querySelector('[data-cmd="undo"]').disabled = !editor.can().undo();
        form.querySelector('[data-cmd="redo"]').disabled = !editor.can().redo();
        tableTools.hidden = !editor.isActive('table');
        const onImage = editor.isActive('image');
        imageTools.hidden = !onImage;
        if (onImage) {
            const { float, size } = editor.getAttributes('image');
            IMG_FLOATS.forEach((f) => form.querySelector(`[data-cmd="img-${f}"]`).setAttribute('aria-pressed', String(float === f)));
            IMG_SIZES.forEach((z) => form.querySelector(`[data-cmd="img-${z}"]`).setAttribute('aria-pressed', String(size === z)));
        }

        const text = editor.getText().trim();
        const words = text ? text.split(/\s+/).length : 0;
        form.querySelector('[data-words]').textContent = `${words} ${words === 1 ? 'palabra' : 'palabras'}`;
        form.querySelector('[data-chars]').textContent = `${text.length} caracteres`;
        form.querySelector('[data-reading]').textContent = `${Math.max(1, Math.ceil(words / 200))} min de lectura`;
    }
    refresh();

    // ── Enlaces ──
    const linkDialog = document.querySelector('[data-link-dialog]');
    const linkUrl = linkDialog.querySelector('[data-link-url]');
    function openLinkDialog() {
        linkUrl.value = editor.getAttributes('link').href || '';
        linkDialog.showModal();
        linkUrl.focus();
    }
    linkDialog.addEventListener('close', () => {
        if (linkDialog.returnValue === 'remove') {
            chain().extendMarkRange('link').unsetLink().run();
        } else if (linkDialog.returnValue === 'ok') {
            const url = linkUrl.value.trim();
            // Solo http(s) y mailto: nada de javascript: ni data:
            if (/^(https?:\/\/|mailto:)/i.test(url)) {
                chain().extendMarkRange('link').setLink({ href: url }).run();
            } else if (url) {
                alert('El enlace debe empezar por https://, http:// o mailto:');
            }
        }
    });

    // ── Imágenes (subida al servidor, validada allí) ──
    const imageInput = form.querySelector('[data-image-input]');
    const ACCEPTED = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];
    async function uploadImage(file, pos = null) {
        if (!ACCEPTED.includes(file.type)) { alert('Solo se permiten imágenes JPG, PNG, WebP o GIF.'); return; }
        if (file.size > 4 * 1024 * 1024) { alert('La imagen supera los 4 MB.'); return; }
        const body = new FormData();
        body.append('image', file);
        saveState.textContent = 'Subiendo imagen…';
        try {
            const res = await fetch(form.dataset.uploadUrl, {
                method: 'POST', body, credentials: 'same-origin',
                headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.errors?.image?.[0] || data.message || 'Error al subir');
            const alt = file.name.replace(/\.[^.]+$/, '').replace(/[-_]+/g, ' ');
            const node = { type: 'image', attrs: { src: data.url, alt } };
            if (pos !== null) editor.chain().focus().insertContentAt(pos, node).run();
            else chain().insertContent(node).run();
            saveState.textContent = 'Imagen insertada · selecciónala para moverla o cambiar su tamaño';
        } catch (err) {
            alert(err.message);
            saveState.textContent = 'No se pudo subir la imagen';
        }
    }
    imageInput.addEventListener('change', () => {
        const file = imageInput.files[0];
        imageInput.value = '';
        if (file) uploadImage(file);
    });
    editor.setOptions({
        editorProps: {
            ...editor.options.editorProps,
            // Arrastrar imágenes desde el escritorio a la hoja
            handleDrop: (view, event, _slice, moved) => {
                const files = [...(event.dataTransfer?.files || [])].filter((f) => f.type.startsWith('image/'));
                if (moved || !files.length) return false;
                event.preventDefault();
                const pos = view.posAtCoords({ left: event.clientX, top: event.clientY })?.pos ?? null;
                files.forEach((f) => uploadImage(f, pos));
                return true;
            },
            // Pegar una imagen copiada (Ctrl+V)
            handlePaste: (_view, event) => {
                const files = [...(event.clipboardData?.files || [])].filter((f) => f.type.startsWith('image/'));
                if (!files.length) return false;
                event.preventDefault();
                files.forEach((f) => uploadImage(f));
                return true;
            },
        },
    });

    // ── Título que crece solo ──
    const fitTitle = () => { titleEl.style.height = 'auto'; titleEl.style.height = `${titleEl.scrollHeight}px`; };
    titleEl.addEventListener('input', () => {
        fitTitle();
        markDirty();
        form.querySelector('[data-doc-name]').textContent = titleEl.value || 'Documento sin título';
    });
    titleEl.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); editor.commands.focus('start'); } });
    fitTitle();

    // ── Estado / programar ──
    const schedule = form.querySelector('[data-schedule]');
    form.querySelectorAll('[data-status]').forEach((r) => r.addEventListener('change', () => {
        schedule.hidden = r.value !== 'scheduled' || !r.checked;
    }));

    // ── Panel en móvil ──
    const panel = form.querySelector('[data-panel]');
    const panelBtn = form.querySelector('[data-toggle-panel]');
    panelBtn.addEventListener('click', () => {
        const open = panel.classList.toggle('open');
        panelBtn.setAttribute('aria-expanded', String(open));
    });

    // ── Borrador local y aviso de cambios sin guardar ──
    let draftTimer;
    function markDirty() {
        dirty = true;
        saveState.textContent = 'Cambios sin guardar';
        clearTimeout(draftTimer);
        draftTimer = setTimeout(() => {
            try {
                localStorage.setItem(draftKey, JSON.stringify({ t: Date.now(), title: titleEl.value, html: editor.getHTML() }));
                saveState.textContent = 'Copia local guardada · falta Guardar';
            } catch { /* almacenamiento lleno o bloqueado */ }
        }, 800);
    }
    try {
        const saved = JSON.parse(localStorage.getItem(draftKey) || 'null');
        const hasServerErrors = !!form.querySelector('.flash-error');
        if (saved && !hasServerErrors && saved.html !== editor.getHTML()
            && confirm('Hay una copia local más reciente de este documento sin guardar. ¿Recuperarla?')) {
            editor.commands.setContent(saved.html);
            titleEl.value = saved.title;
            fitTitle();
            markDirty();
        } else if (saved) {
            localStorage.removeItem(draftKey);
        }
    } catch { /* nada */ }

    window.addEventListener('beforeunload', (e) => { if (dirty) { e.preventDefault(); } });

    form.addEventListener('submit', () => {
        input.value = editor.isEmpty ? '' : editor.getHTML();
        dirty = false;
        try { localStorage.removeItem(draftKey); } catch { /* nada */ }
    });

    // Ctrl/Cmd + S guarda, Ctrl/Cmd + K enlace
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); form.requestSubmit(); }
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k' && editor.isFocused) { e.preventDefault(); openLinkDialog(); }
    });
}
