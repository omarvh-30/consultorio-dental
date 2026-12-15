function enhanceSearch(form) {
    const input = form.elements.q;
    const summary = document.getElementById(`${form.id}-resumen`);
    const results = document.getElementById(`${form.id}-resultados`);
    const status = document.getElementById(`${form.id}-estado`);
    const actions = document.getElementById(`${form.id}-acciones`);
    const exactDate = form.elements.fecha;
    let renderedUrl = new URL(window.location.href);
    renderedUrl.searchParams.sort();
    let timer;
    let pending;

    function filterUrl() {
        const url = new URL(form.action);
        for (const [name, value] of new FormData(form)) {
            const trimmed = value.trim();
            if (trimmed) url.searchParams.set(name, trimmed);
        }
        url.searchParams.sort();
        return url;
    }

    async function updateResults(url) {
        const controller = new AbortController();
        pending = controller;
        results.setAttribute('aria-busy', 'true');
        status.textContent = 'Buscando…';

        const requestUrl = new URL(url);
        requestUrl.searchParams.set('_listado', '1');

        try {
            const response = await fetch(requestUrl, { signal: controller.signal, cache: 'no-store' });
            if (!response.ok || response.redirected) throw new Error('No se pudo cargar el listado.');

            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const nextSummary = page.getElementById(summary.id);
            const nextResults = page.getElementById(results.id);
            if (!nextSummary || !nextResults) throw new Error('Faltan los resultados de la búsqueda.');
            if (controller.signal.aborted) return;

            summary.replaceChildren(...nextSummary.childNodes);
            results.replaceChildren(...nextResults.childNodes);
            const nextActions = actions && page.getElementById(actions.id);
            if (nextActions) actions.replaceChildren(...nextActions.childNodes);
            window.history.replaceState(window.history.state, '', url);
            renderedUrl = url;
            status.textContent = '';
        } catch {
            if (!controller.signal.aborted) {
                status.textContent = 'No se pudo actualizar la búsqueda. Usa el botón Buscar para reintentar.';
            }
        } finally {
            if (pending === controller) {
                results.removeAttribute('aria-busy');
                pending = null;
            }
        }
    }

    function scheduleSearch(delay) {
        clearTimeout(timer);
        pending?.abort();
        status.textContent = '';
        results.removeAttribute('aria-busy');
        const url = filterUrl();
        if (url.href === renderedUrl.href) return;
        if (delay) timer = setTimeout(() => updateResults(url), delay);
        else updateResults(url);
    }

    input.addEventListener('input', event => {
        if (!event.isComposing) scheduleSearch(300);
    });
    input.addEventListener('compositionend', () => scheduleSearch(300));
    form.addEventListener('change', ({ target }) => {
        if (!target.matches('select, input[type="date"], input[type="radio"]')) return;

        if (exactDate && target.name === 'periodo') exactDate.value = '';
        if (target === exactDate) {
            for (const period of form.querySelectorAll('input[name="periodo"]')) {
                period.checked = !exactDate.value && !period.value;
            }
        }

        scheduleSearch(0);
    });
    form.addEventListener('submit', () => {
        clearTimeout(timer);
        pending?.abort();
    });
}

document.querySelectorAll('form[data-live-search]').forEach(enhanceSearch);
