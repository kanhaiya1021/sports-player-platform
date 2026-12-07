document.addEventListener('DOMContentLoaded', () => {
    const directory = document.getElementById('spp-tournament-directory');
    const status = document.getElementById('spp-tournament-status');
    if (!directory || !status) return;

    let layout = 'grid';
    let controller;

    const applyLayout = () => {
        directory.querySelector('.spp-tournament-views').hidden = false;
        directory.querySelector('.spp-tournament-cards').dataset.layout = layout;
        for (const button of directory.querySelectorAll('[data-view]')) {
            button.setAttribute('aria-pressed', String(button.dataset.view === layout));
        }
    };

    const load = async (url, pushHistory = true) => {
        controller?.abort();
        const request = new AbortController();
        controller = request;
        directory.setAttribute('aria-busy', 'true');
        status.textContent = status.dataset.loading;
        try {
            const response = await fetch(url, { signal: request.signal });
            if (!response.ok) throw new Error('Tournament request failed');
            const html = await response.text();
            const parsedDocument = new DOMParser().parseFromString(html, 'text/html');
            const nextDirectory = parsedDocument.getElementById('spp-tournament-directory');
            if (!nextDirectory) throw new Error('Tournament results missing');
            if (request.signal.aborted) return;
            directory.replaceChildren(...nextDirectory.childNodes);
            applyLayout();
            if (pushHistory && url.href !== window.location.href) {
                window.history.pushState(null, '', url);
            }
            status.textContent = directory.querySelector('.spp-tournament-count').textContent;
            directory.querySelector('.spp-tournament-count').focus();
        } catch (error) {
            if (!request.signal.aborted) status.textContent = status.dataset.error;
        } finally {
            if (controller === request) directory.removeAttribute('aria-busy');
        }
    };

    directory.addEventListener('click', (event) => {
        const button = event.target.closest('[data-view]');
        if (button) {
            layout = button.dataset.view;
            applyLayout();
            return;
        }
        const link = event.target.closest('.spp-tournament-categories a, .spp-tournament-pagination a');
        if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        load(new URL(link.href));
    });

    window.addEventListener('popstate', () => load(new URL(window.location.href), false));
    applyLayout();
});
