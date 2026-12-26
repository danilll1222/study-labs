const toggle = document.getElementById('toggle');
const nav = document.getElementById('navigation');
if (toggle && nav) {
    toggle.addEventListener('click', () => {
        const open = nav.classList.toggle('open');
        toggle.setAttribute('aria-expanded', String(open));
        toggle.textContent = open ? 'Закрыть' : 'Меню';
    });
}
const panels = document.querySelectorAll('.faq details');
panels.forEach(panel => panel.addEventListener('toggle', () => {
    if (panel.open) panels.forEach(other => {
        if (other !== panel) other.open = false;
    });
}));
