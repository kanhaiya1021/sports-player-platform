document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('spp-coaches-form');
    const results = document.getElementById('spp-coaches-results');
    const status = document.getElementById('spp-coaches-status');
    if (!form || !results || !status) return;

    const name = form.elements.namedItem('coach_name');
    const experience = form.elements.namedItem('coach_experience');
    const reset = form.querySelector('.spp-coaches-reset');
    let controller;
    let timer;

    const syncForm = (url) => {
        name.value = url.searchParams.get('coach_name') || '';
        experience.value = url.searchParams.get('coach_experience') || '';
        reset.hidden = !name.value && !experience.value;
    };

    const filteredUrl = () => {
        const url = new URL(form.action);
        for (const [key, value] of new FormData(form)) {
            if (value !== '') url.searchParams.set(key, value);
        }
        return url;
    };

    const load = async (url, updateHistory = true, focusResults = false) => {
        clearTimeout(timer);
        controller?.abort();
        const request = new AbortController();
        controller = request;
        results.setAttribute('aria-busy', 'true');
        status.textContent = status.dataset.loading;
        reset.hidden = !name.value && !experience.value;

        try {
            const response = await fetch(url, {
                signal: request.signal,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error('Coach request failed');
            const html = await response.text();
            const parsedDocument = new DOMParser().parseFromString(html, 'text/html');
            const nextResults = parsedDocument.getElementById('spp-coaches-results');
            if (!nextResults) throw new Error('Coach results missing');
            if (request.signal.aborted) return;

            results.replaceChildren(...nextResults.childNodes);
            if (updateHistory && url.href !== window.location.href) {
                window.history.pushState(null, '', url);
            }
            status.textContent = results.querySelector('.spp-coaches-count').textContent;
            if (focusResults) results.querySelector('.spp-coaches-count').focus();
        } catch (error) {
            if (error.name !== 'AbortError' && !request.signal.aborted) {
                status.textContent = status.dataset.error;
            }
        } finally {
            if (controller === request) results.removeAttribute('aria-busy');
        }
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        load(filteredUrl());
    });

    name.addEventListener('input', () => {
        clearTimeout(timer);
        controller?.abort();
        timer = setTimeout(() => load(filteredUrl()), 300);
    });

    experience.addEventListener('change', () => load(filteredUrl()));

    reset.addEventListener('click', (event) => {
        event.preventDefault();
        const url = new URL(form.action);
        syncForm(url);
        load(url);
    });

    results.addEventListener('click', (event) => {
        const link = event.target.closest('.spp-coaches-pagination a');
        if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        load(new URL(link.href), true, true);
    });

    window.addEventListener('popstate', () => {
        const url = new URL(window.location.href);
        syncForm(url);
        load(url, false);
    });
});
