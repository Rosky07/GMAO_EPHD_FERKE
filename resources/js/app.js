const menuToggle = document.querySelector('#menu-toggle');
const sidebar = document.querySelector('#sidebar');
const overlay = document.querySelector('#sidebar-overlay');

function closeSidebar() {
    sidebar?.classList.add('-translate-x-full');
    overlay?.classList.add('hidden');
    menuToggle?.setAttribute('aria-expanded', 'false');
}

menuToggle?.addEventListener('click', () => {
    const isOpening = sidebar?.classList.contains('-translate-x-full') ?? false;
    sidebar?.classList.toggle('-translate-x-full', !isOpening);
    overlay?.classList.toggle('hidden', !isOpening);
    menuToggle?.setAttribute('aria-expanded', String(isOpening));
});

overlay?.addEventListener('click', closeSidebar);
