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
