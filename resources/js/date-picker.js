if (!CSS.supports('selector(input::-webkit-calendar-picker-indicator)')) {
    document.addEventListener('click', ({ target }) => {
        if (!(target instanceof HTMLInputElement)
            || !target.matches('[type="date"], [type="datetime-local"]')
            || target.matches(':disabled, [readonly]')
            || typeof target.showPicker !== 'function') return;

        try {
            target.showPicker();
        } catch (error) {
            if (!(error instanceof DOMException)) throw error;
        }
    });
}
