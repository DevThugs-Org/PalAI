const toggles = document.querySelectorAll('[data-password-toggle]');

toggles.forEach((button) => {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    if (!input) {
        return;
    }

    button.addEventListener('click', () => {
        const show = input.type === 'password';
        const label = button.dataset.fieldLabel || '';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', show ? 'true' : 'false');
        button.textContent = show ? button.dataset.hideLabel : button.dataset.showLabel;
        button.setAttribute('aria-label', `${show ? button.dataset.hideLabel : button.dataset.showLabel}: ${label}`);
    });
});

function resetSubmit(form) {
    const button = form.querySelector('[data-auth-submit]');
    if (!button) {
        return;
    }
    button.disabled = false;
    button.removeAttribute('aria-busy');
    const label = button.querySelector('[data-submit-label]');
    if (label && button.dataset.label) {
        label.textContent = button.dataset.label;
    }
}

document.querySelectorAll('[data-auth-form]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }
        const button = form.querySelector('[data-auth-submit]');
        if (!button || button.disabled) {
            event.preventDefault();
            return;
        }
        form.dataset.submitting = 'true';
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        const label = button.querySelector('[data-submit-label]');
        if (label && button.dataset.loading) {
            label.textContent = button.dataset.loading;
        }
    });
});

window.addEventListener('pageshow', () => {
    document.querySelectorAll('[data-auth-form]').forEach((form) => {
        delete form.dataset.submitting;
        resetSubmit(form);
    });
});

document.addEventListener('click', (event) => {
    document.querySelectorAll('[data-auth-lang][open]').forEach((dropdown) => {
        if (!dropdown.contains(event.target)) {
            dropdown.removeAttribute('open');
        }
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }
    document.querySelectorAll('[data-auth-lang][open]').forEach((dropdown) => {
        dropdown.removeAttribute('open');
        dropdown.querySelector('summary')?.focus();
    });
});

const firstInvalid = document.querySelector('[aria-invalid="true"]');
if (firstInvalid) {
    firstInvalid.focus();
}
