function enhanceSearch(form) {
    const input = form.elements.q;
    const summary = document.getElementById(`${form.id}-resumen`);
    const results = document.getElementById(`${form.id}-resultados`);
    const status = document.getElementById(`${form.id}-estado`);
    let renderedTerm = input.value.trim();
    let timer;
    let pending;

    async function updateResults(term) {
        const controller = new AbortController();
        pending = controller;
        results.setAttribute('aria-busy', 'true');
        status.textContent = 'Buscando…';

        const url = new URL(window.location.href);
        if (term) {
            url.searchParams.set('q', term);
        } else {
            url.searchParams.delete('q');
        }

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
            window.history.replaceState(window.history.state, '', url);
            renderedTerm = term;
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

    function scheduleSearch(event) {
        clearTimeout(timer);
        pending?.abort();
        status.textContent = '';
        if (event.isComposing) return;

        const term = input.value.trim();
        if (term !== renderedTerm) {
            timer = setTimeout(() => updateResults(term), 300);
        }
    }

    input.addEventListener('input', scheduleSearch);
    input.addEventListener('compositionend', scheduleSearch);
    form.addEventListener('submit', () => {
        clearTimeout(timer);
        pending?.abort();
    });
}

document.querySelectorAll('form[data-live-search]').forEach(enhanceSearch);
