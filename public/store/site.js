(() => {
    const key = 'adetto:wishlist:v1';
    const wishlist = document.querySelector('[data-wishlist]');
    let saved = [];
    try {
        const stored = JSON.parse(localStorage.getItem(key) || '[]');
        if (Array.isArray(stored)) saved = stored.filter(x => typeof x === 'string' && x.length <= 191).slice(0, 50);
    } catch {}
    const sync = () => {
        document.querySelectorAll('[data-save]').forEach(button => button.setAttribute('aria-pressed', String(saved.includes(button.dataset.save))));
        if (!wishlist) return;
        const url = new URL(wishlist.dataset.url);
        saved.forEach(slug => url.searchParams.append('saved[]', slug));
        const requested = new URL(location.href).searchParams.getAll('saved[]');
        if (JSON.stringify(requested) !== JSON.stringify(saved)) location.replace(url);
    };
    sync();
    document.addEventListener('click', event => {
        const toggle = event.target.closest('[data-save]');
        if (toggle) {
            const slug = toggle.dataset.save;
            saved = saved.includes(slug) ? saved.filter(item => item !== slug) : [slug, ...saved].slice(0, 50);
            try { localStorage.setItem(key, JSON.stringify(saved)); } catch {}
            sync();
        }
        const thumbnail = event.target.closest('[data-gallery]');
        if (thumbnail) {
            const image = document.getElementById('product-image');
            image.src = thumbnail.dataset.gallery;
            image.alt = thumbnail.dataset.alt;
            document.querySelectorAll('[data-gallery]').forEach(button => button.setAttribute('aria-pressed', String(button === thumbnail)));
        }
        const password = event.target.closest('[data-password]');
        if (password) {
            const field = document.getElementById(password.dataset.password);
            field.type = field.type === 'password' ? 'text' : 'password';
            password.setAttribute('aria-pressed', String(field.type === 'text'));
        }
    });
    document.querySelectorAll('[data-submit-once]').forEach(form => form.addEventListener('submit', () => {
        const button = form.querySelector('button[type="submit"]');
        if (button) button.disabled = true;
    }));
})();

(() => {
    const form = document.querySelector('[data-search]');
    if (!form) return;
    const input = form.querySelector('input');
    const results = form.querySelector('[data-suggestions]');
    let timer;
    let controller;
    const close = () => {
        clearTimeout(timer);
        controller?.abort();
        results.replaceChildren();
        results.hidden = true;
    };
    input.addEventListener('input', () => {
        close();
        const term = input.value.trim();
        if (term.length < 2) return;
        timer = setTimeout(async () => {
            const pending = new AbortController();
            controller = pending;
            const endpoint = new URL(form.dataset.search);
            endpoint.searchParams.set('q', term);
            try {
                const response = await fetch(endpoint, {signal: pending.signal, headers: {Accept: 'application/json'}});
                if (!response.ok) return;
                const items = await response.json();
                if (pending.signal.aborted) return;
                items.forEach(item => {
                    const link = document.createElement('a');
                    link.href = item.url;
                    if (item.image) {
                        const image = document.createElement('img');
                        image.src = item.image;
                        image.alt = '';
                        link.append(image);
                    }
                    link.append(document.createTextNode(item.name));
                    results.append(link);
                });
                results.hidden = items.length === 0;
            } catch {}
        }, 250);
    });
    form.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !results.hidden) {
            close();
            input.focus();
        }
    });
    document.addEventListener('click', event => {
        if (!form.contains(event.target)) close();
    });
})();

window.addEventListener('pageshow', event => {
    if (event.persisted) document.querySelectorAll('[data-submit-once] button[type="submit"]').forEach(button => {
        button.disabled = false;
    });
});

// Progressive enhancement: without JavaScript, every section remains visible.
(() => {
    if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const elements = [...document.querySelectorAll('[data-reveal]')];
    if (!elements.length) return;

    elements.forEach(element => {
        const group = element.parentElement;
        if (group?.classList.contains('product-grid') || group?.classList.contains('category-links')) {
            const index = [...group.children].indexOf(element);
            element.style.setProperty('--reveal-delay', `${Math.min(index % 4, 3) * 75}ms`);
        }
    });

    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
        });
    }, { rootMargin: '0px 0px 40px 0px', threshold: 0.05 });

    elements.forEach(element => observer.observe(element));
    document.documentElement.classList.add('store-reveal-ready');
})();
