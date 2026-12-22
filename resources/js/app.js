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

// Échap ferme le menu mobile et rend le focus au bouton qui l'a ouvert.
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && menuToggle?.getAttribute('aria-expanded') === 'true') {
        closeSidebar();
        menuToggle.focus();
    }
});

// Bouton « afficher / masquer le mot de passe » (data-toggle-password="<id du champ>").
document.querySelectorAll('[data-toggle-password]').forEach((button) => {
    const input = document.getElementById(button.dataset.togglePassword);

    button.addEventListener('click', () => {
        if (!input) {
            return;
        }
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
        button.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        button.querySelector('[data-when="hidden"]')?.classList.toggle('hidden', show);
        button.querySelector('[data-when="shown"]')?.classList.toggle('hidden', !show);
        input.focus();
    });
});

// Après un renvoi avec erreurs, place le focus sur le premier champ invalide.
document.querySelector('[aria-invalid="true"]')?.focus();

// Empêche le double envoi : le bouton est désactivé pendant le traitement.
// Les formulaires annulés (confirm() refusé), GET ou marqués data-no-lock ne sont pas bloqués.
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (event.defaultPrevented || !(form instanceof HTMLFormElement) || form.hasAttribute('data-no-lock') || form.method.toLowerCase() === 'get') {
        return;
    }

    form.setAttribute('aria-busy', 'true');
    form.querySelectorAll('button[type="submit"], button:not([type])').forEach((button) => {
        button.disabled = true;
        if (button.dataset.loadingText) {
            button.textContent = button.dataset.loadingText;
        }
    });
});

// Retour arrière depuis le cache du navigateur : réactive les boutons.
window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        document.querySelectorAll('form[aria-busy="true"]').forEach((form) => {
            form.removeAttribute('aria-busy');
            form.querySelectorAll('button:disabled').forEach((button) => { button.disabled = false; });
        });
    }
});
