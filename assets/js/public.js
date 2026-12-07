document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('spp-directory-filters');
    const grid = document.getElementById('spp-directory-grid');
    const count = document.getElementById('spp-results-count');
    const pagination = document.getElementById('spp-directory-pagination');
    const reset = document.getElementById('spp-dir-reset');
    const feedback = document.getElementById('spp-directory-feedback');
    if (!form || !grid || !count || !pagination || !reset || typeof SPP_Public === 'undefined') return;

    const archiveUrl = new URL(form.action);
    const fields = Array.from(form.elements).filter((field) => field.name.startsWith('spp_'));
    let pendingRequest;
    let inputTimer;

    const pageFromUrl = (url) => Number(url.searchParams.get('paged')) || 1;
    const filterValue = (url, name) => {
        const previousName = name === 'spp_sort' ? 'orderby' : name.substring(4);
        return url.searchParams.get(name) ?? url.searchParams.get(previousName) ?? '';
    };
    const syncForm = (url) => {
        for (const field of fields) {
            const value = filterValue(url, field.name);
            field.value = field.name === 'spp_sort' && !['name', 'grad_year'].includes(value)
                ? 'recently_added'
                : value;
        }
        const extra = form.querySelector('.spp-directory-extra');
        if (extra) {
            extra.open = Array.from(extra.querySelectorAll('[name]')).some((field) => field.value && !(field.name === 'spp_sort' && field.value === 'recently_added'));
        }
    };
    const urlFromForm = () => {
        const url = new URL(archiveUrl);
        for (const field of fields) {
            const value = field.value.trim();
            if (value && !(field.name === 'spp_sort' && value === 'recently_added')) {
                url.searchParams.set(field.name, value);
            }
        }
        return url;
    };

    window.history.replaceState({
        ...window.history.state,
        sppDirectoryPage: Number(pagination.dataset.page) || 1,
    }, '');

    const loadResults = async (url, page, pushHistory) => {
        clearTimeout(inputTimer);
        pendingRequest?.abort();
        const request = new AbortController();
        pendingRequest = request;

        const body = new URLSearchParams({
            action: 'spp_filter_players',
            nonce: SPP_Public.nonce,
            paged: String(page),
        });
        for (const field of fields) {
            body.set(field.name, filterValue(url, field.name));
        }

        grid.setAttribute('aria-busy', 'true');
        if (feedback) feedback.textContent = SPP_Public.i18n.loading_players;
        try {
            const response = await fetch(SPP_Public.ajax_url, { method: 'POST', body, signal: request.signal });
            if (!response.ok) throw new Error('Directory request failed');
            const {success, data} = await response.json();
            if (!success || !data) throw new Error('Directory response was invalid');
            if (request.signal.aborted) return;

            grid.innerHTML = data.html;
            pagination.innerHTML = data.pagination;
            pagination.dataset.page = data.paged;
            count.textContent = SPP_Public.i18n.showing_players.replace('%d', data.found);
            if (feedback) feedback.textContent = '';

            if (pushHistory && window.location.href !== url.href) {
                window.history.pushState({sppDirectoryPage: data.paged}, '', url);
            }
        } catch (error) {
            if (request.signal.aborted) return;
            if (feedback) feedback.textContent = SPP_Public.i18n.filter_error;
        } finally {
            if (pendingRequest === request) {
                grid.removeAttribute('aria-busy');
            }
        }
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        loadResults(urlFromForm(), 1, true);
    });

    form.addEventListener('input', () => {
        clearTimeout(inputTimer);
        pendingRequest?.abort();
        if (form.checkValidity()) {
            inputTimer = setTimeout(() => loadResults(urlFromForm(), 1, true), 300);
        }
    });

    const followLink = (event, link) => {
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        const url = new URL(link.href);
        syncForm(url);
        loadResults(url, pageFromUrl(url), true);
    };

    pagination.addEventListener('click', (event) => {
        const link = event.target.closest('a');
        if (link) followLink(event, link);
    });
    reset.addEventListener('click', (event) => followLink(event, reset));

    window.addEventListener('popstate', (event) => {
        const url = new URL(window.location.href);
        syncForm(url);
        loadResults(url, event.state?.sppDirectoryPage ?? pageFromUrl(url), false);
    });
});

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('spp-rankings-form');
    const results = document.getElementById('spp-rankings-results');
    const loading = document.getElementById('spp-rankings-loading');
    if (!form || !results || typeof SPP_Public === 'undefined') return;

    const search = form.querySelector('#spp_rankings_search');
    const category = form.querySelector('#spp_ranking_category');
    const sport = form.querySelector('#spp_ranking_sport');
    const sort = form.querySelector('#spp_ranking_sort');
    const perPage = form.querySelector('#spp_ranking_per_page');
    const clear = document.getElementById('spp-rankings-clear');
    const defaultPerPage = form.dataset.defaultPerPage || '25';
    let debounceTimer = 0;
    let activeRequest = null;
    let requestId = 0;

    const buildUrl = (page = 1) => {
        const url = new URL(SPP_Public.rest_url, window.location.origin);
        if (category.value) url.searchParams.set('category', category.value);
        if (search.value.trim()) url.searchParams.set('q', search.value.trim());
        if (sport.value) url.searchParams.set('sport', sport.value);
        if (sort.value) url.searchParams.set('sort', sort.value);
        url.searchParams.set('page', String(page));
        url.searchParams.set('per_page', perPage?.value || defaultPerPage);
        return url;
    };

    const syncBrowserUrl = (page) => {
        const url = new URL(window.location.href);
        ['spp_category', 'spp_search', 'spp_sport', 'spp_sort', 'spp_page', 'spp_per_page'].forEach((name) => url.searchParams.delete(name));
        if (category.value) url.searchParams.set('spp_category', category.value);
        if (search.value.trim()) url.searchParams.set('spp_search', search.value.trim());
        if (sport.value) url.searchParams.set('spp_sport', sport.value);
        if (sort.value && sort.value !== 'rank') url.searchParams.set('spp_sort', sort.value);
        if (perPage?.value && perPage.value !== defaultPerPage) url.searchParams.set('spp_per_page', perPage.value);
        if (page > 1) url.searchParams.set('spp_page', String(page));
        window.history.pushState({ sppRankingsPage: page }, '', url);
    };

    const load = async (page = 1, pushHistory = true) => {
        window.clearTimeout(debounceTimer);
        activeRequest?.abort();
        const controller = new AbortController();
        activeRequest = controller;
        const currentRequest = ++requestId;

        results.setAttribute('aria-busy', 'true');
        if (loading) loading.hidden = false;

        try {
            const response = await fetch(buildUrl(page), {
                method: 'GET',
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            if (!response.ok) throw new Error('Rankings request failed');
            const data = await response.json();
            if (controller.signal.aborted || currentRequest !== requestId) return;

            results.innerHTML = data.html ?? '';
            const resolvedPage = Number(data.page) || page;
            if (pushHistory) syncBrowserUrl(resolvedPage);
        } catch (error) {
            if (controller.signal.aborted) return;
            results.innerHTML = '<div class="spp-rankings-empty" role="alert"><h3>Unable to load rankings</h3><p>Please try your filters again.</p></div>';
        } finally {
            if (currentRequest === requestId) {
                results.removeAttribute('aria-busy');
                if (loading) loading.hidden = true;
                activeRequest = null;
            }
        }
    };

    const resetAndLoad = () => {
        search.value = '';
        category.value = '';
        sport.value = '';
        sort.value = 'rank';
        if (perPage) perPage.value = defaultPerPage;
        load(1, true);
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        load(1, true);
    });

    [category, sport, sort, perPage].forEach((field) => {
        if (!field) return;
        field.addEventListener('change', () => load(1, true));
    });

    search.addEventListener('input', () => {
        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(() => load(1, true), 350);
    });

    clear?.addEventListener('click', resetAndLoad);

    results.addEventListener('click', (event) => {
        const pageButton = event.target.closest('[data-spp-rankings-page]');
        if (pageButton) {
            if (pageButton.disabled || pageButton.getAttribute('aria-disabled') === 'true') return;
            event.preventDefault();
            load(Number(pageButton.dataset.sppRankingsPage) || 1, true);
            return;
        }
        const paginationLink = event.target.closest('.spp-rankings-pagination a');
        if (paginationLink) {
            event.preventDefault();
            const page = Number(new URL(paginationLink.href).searchParams.get('spp_page')) || 1;
            load(page, true);
            return;
        }
        if (event.target.closest('.spp-rankings-clear-empty')) resetAndLoad();
    });

    window.addEventListener('popstate', () => {
        const url = new URL(window.location.href);
        category.value = url.searchParams.get('spp_category') || '';
        search.value = url.searchParams.get('spp_search') || '';
        sport.value = url.searchParams.get('spp_sport') || '';
        sort.value = url.searchParams.get('spp_sort') || 'rank';
        if (perPage) perPage.value = url.searchParams.get('spp_per_page') || defaultPerPage;
        load(Number(url.searchParams.get('spp_page')) || 1, false);
    });
});
