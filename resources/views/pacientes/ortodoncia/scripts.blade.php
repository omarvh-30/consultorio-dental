<script type="module">
(() => {
    @if (request('tab') === 'ortodoncia' || $erroresOrtodoncia->any())
        bootstrap.Tab.getOrCreateInstance(document.getElementById('ortodoncia-tab')).show();
        const modalSeleccionado = document.getElementById(@json($modalOrtodoncia ?? ''));
        if (modalSeleccionado) {
            const paso = @json(session('ortodoncia_paso'));
            if (paso) {
                modalSeleccionado.addEventListener('shown.bs.modal', () => {
                    document.getElementById(paso + '-' + modalSeleccionado.id)?.scrollIntoView({ block: 'nearest' });
                }, { once: true });
            }
            bootstrap.Modal.getOrCreateInstance(modalSeleccionado).show();
        }
    @endif

    document.querySelectorAll('[data-abrir-citas]').forEach((boton) => {
        boton.addEventListener('click', () => {
            const pestana = document.getElementById(boton.dataset.abrirCitas);
            bootstrap.Tab.getOrCreateInstance(pestana).show();
            pestana.focus();
        });
    });

    document.querySelectorAll('[id^="seguimiento-ortodoncia-"].modal').forEach((modal) => {
        modal.addEventListener('shown.bs.tab', () => {
            modal.querySelector('.modal-body').scrollTop = 0;
        });
    });

    document.querySelectorAll('[data-ortodoncia-cita]').forEach((form) => {
        const campos = form.querySelector('[data-campos-cita]');
        const firmaPanel = form.querySelector('[data-firma-cita]');
        const confirmar = form.querySelector('[data-confirmar-cita]');
        const limpiar = form.querySelector('[data-limpiar-firma]');
        const error = form.querySelector('[data-error-cita]');
        let firma;

        const mostrarError = (mensaje) => {
            error.textContent = mensaje;
            error.classList.toggle('d-none', !mensaje);
        };

        form.addEventListener('submit', (event) => {
            if (event.submitter === confirmar) {
                if (!firma || firma.isEmpty()) {
                    event.preventDefault();
                    mostrarError('La firma del paciente es obligatoria.');
                    return;
                }
                form.elements.firma.value = firma.toDataURL('image/png');
                confirmar.disabled = true;
                return;
            }

            event.preventDefault();
            const { arco_superior, arco_inferior, fecha, pago } = form.elements;
            if (!arco_superior.value.trim() && !arco_inferior.value.trim()) {
                mostrarError('Indica al menos un arco.');
                arco_superior.focus();
                return;
            }
            if (typeof window.createSignaturePad !== 'function' || typeof window.SignaturePad !== 'function') {
                mostrarError('El área de firma no está disponible. Recarga la página e inténtalo de nuevo.');
                return;
            }
            mostrarError('');
            const fechaCita = fecha.value.split('-').reverse().join('/');
            form.querySelector('[data-resumen-cita]').textContent =
                fechaCita + ' · Arco superior ' + (arco_superior.value || '—') +
                ' · Arco inferior ' + (arco_inferior.value || '—') +
                ' · Cobro $' + Number(pago.value).toFixed(2);
            campos.classList.add('d-none');
            firmaPanel.classList.remove('d-none');
            firma = window.createSignaturePad(firmaPanel.querySelector('canvas'));
            confirmar.disabled = false;
            limpiar.disabled = false;
            confirmar.focus();
        });

        limpiar.addEventListener('click', () => {
            firma.clear();
            mostrarError('');
        });

        form.closest('.modal').addEventListener('hidden.bs.modal', () => {
            firma = null;
            form.reset();
            campos.classList.remove('d-none');
            firmaPanel.classList.add('d-none');
            confirmar.disabled = true;
            limpiar.disabled = true;
            mostrarError('');
        });
    });
})();
</script>
