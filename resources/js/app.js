import './bootstrap';
import 'bootstrap/dist/js/bootstrap.bundle.min.js';

function addPasswordVisibilityToggle(input) {
    if (!(input instanceof HTMLInputElement) || input.dataset.passwordToggleReady === 'true') {
        return;
    }

    const parent = input.parentElement;

    if (!parent) {
        return;
    }

    input.dataset.passwordToggleReady = 'true';
    input.classList.add('password-toggle-input');

    const wrapper = document.createElement('div');
    wrapper.className = 'password-toggle-wrapper';

    parent.insertBefore(wrapper, input);
    wrapper.appendChild(input);

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'password-toggle-button';
    button.setAttribute('aria-label', 'Show password');
    button.setAttribute('aria-pressed', 'false');
    button.setAttribute('title', 'Show password');
    button.disabled = input.disabled;
    button.innerHTML = '<i class="bi bi-eye" aria-hidden="true"></i>';

    button.addEventListener('click', () => {
        const shouldShowPassword = input.type === 'password';
        const label = shouldShowPassword ? 'Hide password' : 'Show password';

        input.type = shouldShowPassword ? 'text' : 'password';
        button.innerHTML = shouldShowPassword
            ? '<i class="bi bi-eye-slash" aria-hidden="true"></i>'
            : '<i class="bi bi-eye" aria-hidden="true"></i>';
        button.setAttribute('aria-label', label);
        button.setAttribute('title', label);
        button.setAttribute('aria-pressed', String(shouldShowPassword));

        input.focus({ preventScroll: true });
    });

    wrapper.appendChild(button);
}

function initializePasswordVisibilityToggles() {
    const enhancePasswordInputs = (root) => {
        if (root instanceof HTMLInputElement && root.matches('input[type="password"]')) {
            addPasswordVisibilityToggle(root);
        }

        root.querySelectorAll?.('input[type="password"]').forEach(addPasswordVisibilityToggle);
    };

    enhancePasswordInputs(document);

    // Also enhance password fields added to the page dynamically.
    const observer = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            mutation.addedNodes.forEach((node) => {
                if (node instanceof HTMLElement) {
                    enhancePasswordInputs(node);
                }
            });
        });
    });

    observer.observe(document.body, {
        childList: true,
        subtree: true,
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializePasswordVisibilityToggles, { once: true });
} else {
    initializePasswordVisibilityToggles();
}
