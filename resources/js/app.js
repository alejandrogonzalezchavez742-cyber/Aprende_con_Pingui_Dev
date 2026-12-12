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
