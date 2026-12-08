<script>
document.querySelectorAll('[data-guarda-seguimiento]').forEach((modal) => {
    const form = modal.querySelector('[data-guarda-formulario]');
    if (!form) return;

    const campos = form.querySelector('[data-guarda-campos]');
    const resumen = form.querySelector('[data-guarda-resumen]');
    const confirmar = form.querySelector('[data-guarda-confirmar]');
    const limpiar = form.querySelector('[data-guarda-limpiar]');
    const error = form.querySelector('[data-guarda-error]');
    const importe = form.elements.importe;
    let firma;

    const actualizarImporte = () => {
        const tipo = form.elements.tipo.value;
        const esRevision = tipo === 'revision';
        importe.labels[0].textContent = esRevision ? 'Cobro de la revisión' : 'Abono al aparato';
        importe.min = esRevision || tipo === 'abono' ? '0.01' : '0';
        importe.max = esRevision ? '99999999.99' : form.dataset.saldo;
    };

    const mostrarError = (mensaje) => {
        error.textContent = mensaje;
        error.classList.toggle('d-none', !mensaje);
    };

    form.elements.tipo.addEventListener('change', actualizarImporte);
    actualizarImporte();

    form.addEventListener('submit', (event) => {
        if (event.submitter !== confirmar) {
            event.preventDefault();
            form.querySelector('[data-guarda-paso]').textContent = form.elements.tipo.selectedOptions[0].text;
            form.querySelector('[data-guarda-fecha]').textContent = form.elements.fecha.value.split('-').reverse().join('/');
            form.querySelector('[data-guarda-importe]').textContent =
                importe.labels[0].textContent + ' · $' + Number(importe.value).toFixed(2);
            form.querySelector('[data-guarda-notas]').textContent = form.elements.observaciones.value;
            campos.classList.add('d-none');
            resumen.classList.remove('d-none');

            if (typeof window.createSignaturePad !== 'function' || typeof window.SignaturePad !== 'function') {
                mostrarError('El área de firma no está disponible. Recarga la página e inténtalo de nuevo.');
                return;
            }

            firma = window.createSignaturePad(form.querySelector('canvas'));
            confirmar.disabled = false;
            limpiar.disabled = false;
            confirmar.focus();
            return;
        }

        if (!firma || firma.isEmpty()) {
            event.preventDefault();
            mostrarError('La firma del paciente es obligatoria.');
            return;
        }

        form.elements.firma.value = firma.toDataURL('image/png');
        confirmar.disabled = true;
    });

    modal.addEventListener('hidden.bs.modal', () => {
        firma = null;
        form.reset();
        actualizarImporte();
        mostrarError('');
        campos.classList.remove('d-none');
        resumen.classList.add('d-none');
        confirmar.disabled = true;
        limpiar.disabled = true;
    });

    limpiar.addEventListener('click', () => {
        firma.clear();
        mostrarError('');
    });
});
</script>
