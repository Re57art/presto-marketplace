import { Toast } from 'bootstrap';

document.addEventListener('DOMContentLoaded', () => {
    const navbar = document.querySelector('nav.navbar');
    const sentinel = document.getElementById('search-sentinel');

    if (!navbar || !sentinel) return;

    const observer = new IntersectionObserver(
        ([entry]) => navbar.classList.toggle('search-attached', entry.isIntersecting),
        {rootMargin: `-${navbar.offsetHeight}px 0px 0px 0px`}
    );

    observer.observe(sentinel);
});

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('become-revisor-form');
    const button = document.getElementById('become-revisor-submit');

    if (!form || !button) return;

    form.addEventListener('submit', () => {
        button.disabled = true;
        button.textContent = 'Invio in corso...';
    });
});

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.toast[data-autoshow]').forEach((el) => Toast.getOrCreateInstance(el, { delay: 5000 }).show());
});

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-demo-login]');
    if (!button) return;

    const form = document.querySelector('form[action$="/login"]');
    form.querySelector('input[name=email]').value = button.dataset.email;
    form.querySelector('input[name=password]').value = button.dataset.password;

    document.querySelectorAll('[data-demo-login]').forEach((other) => {
        other.classList.toggle('is-active', other === button);
        other.setAttribute('aria-pressed', other === button ? 'true' : 'false');
    });
    form.querySelector('button[type=submit]').focus();
});
