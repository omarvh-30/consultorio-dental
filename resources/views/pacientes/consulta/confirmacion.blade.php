@if (session('success'))
    <div id="consulta-confirmacion" class="alert alert-success alert-dismissible fade show mb-3" role="status">
        <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar confirmación"></button>
    </div>

    @push('scripts')
        <script>
            {
                const aviso = document.getElementById('consulta-confirmacion');
                let plazo;
                const cerrarDespues = () => {
                    clearTimeout(plazo);
                    if (!aviso.matches(':hover, :focus-within')) {
                        plazo = setTimeout(() => bootstrap.Alert.getOrCreateInstance(aviso).close(), 6500);
                    }
                };
                aviso.addEventListener('mouseenter', cerrarDespues);
                aviso.addEventListener('mouseleave', cerrarDespues);
                aviso.addEventListener('focusin', cerrarDespues);
                aviso.addEventListener('focusout', () => requestAnimationFrame(cerrarDespues));
                aviso.addEventListener('closed.bs.alert', () => clearTimeout(plazo));
                cerrarDespues();
            }
        </script>
    @endpush
@endif
