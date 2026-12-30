const sidebar = document.querySelector('[data-ap-sidebar]');
const toggle = document.querySelector('[data-ap-menu]');

// Without JavaScript the navigation simply stays open on small screens.
if (sidebar && toggle) {
    toggle.hidden = false;
    const set = (open) => {
        sidebar.classList.toggle('ap-collapsed', !open);
        toggle.setAttribute('aria-expanded', String(open));
    };
    set(false);
    toggle.addEventListener('click', () => set(sidebar.classList.contains('ap-collapsed')));
}

for (const counter of document.querySelectorAll('[data-ap-counter]')) {
    const field = document.getElementById(counter.dataset.apCounter);
    const update = () => { counter.textContent = `${field.value.length} / ${field.maxLength}`; };
    field.addEventListener('input', update);
    update();
}

for (const button of document.querySelectorAll('[data-ap-print]')) {
    button.hidden = false;
    button.addEventListener('click', () => window.print());
}
