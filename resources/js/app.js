import '@fontsource-variable/bricolage-grotesque';
import '@fontsource-variable/literata';
import '@fontsource-variable/jetbrains-mono';

// Menú móvil
const toggle = document.querySelector('[data-menu-toggle]');
const menu = document.getElementById('menu-movil');
if (toggle && menu) {
    toggle.addEventListener('click', () => {
        const open = menu.hidden;
        menu.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
    });
}

// Confirmación antes de borrar (sin JS en línea: la CSP lo prohíbe)
document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-confirm]');
    if (form && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
    }
}, true);

// 404: reconstruir el iglú y dejarlo caer otra vez
const igloo = document.querySelector('[data-igloo]');
document.querySelector('[data-igloo-rebuild]')?.addEventListener('click', () => {
    igloo.classList.remove('fall');
    void igloo.getBoundingClientRect(); // reinicia las animaciones
    igloo.classList.add('fall');
});

// Selector de iconos de tema: emoji o logo de Devicon ("devicon:<nombre>")
const picker = document.querySelector('[data-icon-picker]');
if (picker) {
    const input = picker.querySelector('[data-icon-input]');
    const preview = picker.querySelector('[data-icon-preview]');
    const panel = picker.querySelector('[data-icon-panel]');
    const openBtn = picker.querySelector('[data-icon-open]');
    const search = picker.querySelector('[data-icon-search]');
    const grid = picker.querySelector('[data-icon-grid]');
    const count = picker.querySelector('[data-icon-count]');
    const base = picker.dataset.base;
    let icons = null;

    const renderPreview = () => {
        preview.replaceChildren();
        const value = input.value.trim();
        const match = value.match(/^devicon:([a-z0-9-]+)$/);
        if (match) {
            const img = document.createElement('img');
            img.src = `${base}/${match[1]}.svg`;
            img.alt = '';
            preview.append(img);
        } else {
            preview.textContent = value || '🧊';
        }
    };

    const renderGrid = () => {
        const q = search.value.trim().toLowerCase();
        const found = icons.filter((i) => !q || i.n.includes(q) || i.a.some((a) => a.toLowerCase().includes(q)));
        grid.replaceChildren(...found.slice(0, 120).map((i) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'icon-option';
            b.title = i.n;
            b.setAttribute('role', 'option');
            b.setAttribute('aria-selected', String(input.value === `devicon:${i.n}`));
            const img = document.createElement('img');
            img.src = `${base}/${i.n}.svg`;
            img.alt = '';
            img.loading = 'lazy';
            const label = document.createElement('span');
            label.textContent = i.n;
            b.append(img, label);
            b.addEventListener('click', () => {
                input.value = `devicon:${i.n}`;
                renderPreview();
                panel.hidden = true;
                openBtn.setAttribute('aria-expanded', 'false');
            });
            return b;
        }));
        count.textContent = found.length > 120 ? `Mostrando 120 de ${found.length}. Escribe para filtrar.` : `${found.length} logos`;
    };

    openBtn.addEventListener('click', async () => {
        panel.hidden = !panel.hidden;
        openBtn.setAttribute('aria-expanded', String(!panel.hidden));
        if (!panel.hidden) {
            if (!icons) {
                count.textContent = 'Cargando logos…';
                icons = await (await fetch(picker.dataset.index)).json();
            }
            renderGrid();
            search.focus();
        }
    });
    search.addEventListener('input', renderGrid);
    search.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); grid.querySelector('button')?.click(); } });
    picker.querySelector('[data-icon-clear]').addEventListener('click', () => { input.value = ''; renderPreview(); });
    input.addEventListener('input', renderPreview);
    renderPreview();
}

// ── Versión estática (GitHub Pages): buscador que funciona en el navegador ──
// Solo se activa si la página la generó `php artisan pingui:publicar`.
const staticBase = document.querySelector('meta[name="pingui-static"]')?.content;
const resultsBox = document.querySelector('[data-search-results]');
if (staticBase !== undefined && resultsBox) {
    const params = new URLSearchParams(location.search);
    const q = (params.get('q') || '').trim().slice(0, 100);
    const tema = params.get('tema') || '';
    const sub = params.get('sub') || '';
    const input = document.querySelector('[data-search-page] input[name="q"]');
    if (input) input.value = q;
    const norm = (s) => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text !== undefined) n.textContent = text; return n; };

    if (q) {
        fetch(`${staticBase}/search-index.json`).then((r) => r.json()).then((index) => {
            const terms = norm(q).split(/\s+/).filter(Boolean);
            const found = index
                .filter((p) => (!tema || p.root === tema) && (!sub || p.topic === sub))
                .filter((p) => { const hay = norm(`${p.title} ${p.text}`); return terms.every((t) => hay.includes(t)); });

            const scope = found.length && (tema || sub) ? ` en ${index.find((p) => p.root === tema)?.rootName ?? 'este tema'}` : '';
            resultsBox.replaceChildren();
            if (!found.length) {
                resultsBox.append(el('div', 'empty', `No encontramos nada para «${q}». Prueba con otra palabra.`));
                return;
            }
            resultsBox.append(el('p', 'mt-6 text-sm text-ink-2', `${found.length} ${found.length === 1 ? 'resultado' : 'resultados'} para «${q}»${scope}`));
            const list = el('div', 'post-list');
            for (const p of found.slice(0, 60)) {
                const row = el('article', 'post-row');
                const h3 = el('h3'); const a = el('a', '', p.title); a.href = p.url; h3.append(a);
                row.append(h3);
                if (p.excerpt) row.append(el('p', '', p.excerpt));
                const meta = el('div', 'meta');
                meta.append(el('span', 'tag', p.topicName), el('span', '', p.date), el('span', '', `· ${p.minutes} min de lectura`));
                row.append(meta);
                list.append(row);
            }
            resultsBox.append(list);
        });
    }
}
