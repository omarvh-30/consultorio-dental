<div class="modal fade" id="consulta-historial" tabindex="-1" aria-labelledby="consulta-historial-titulo">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-4 fw-semibold" id="consulta-historial-titulo">
                    <i class="bi bi-calendar-check me-1" aria-hidden="true"></i> Citas del paciente
                </h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                @include('pacientes.consulta.historial-citas', [
                    'citasHistorial' => $citasRecientes->take(4),
                    'contextoHistorial' => $contextoConsulta,
                    'historialEnModal' => true,
                ])
            </div>
            <div class="modal-footer justify-content-between">
                @if ($citasRecientes->count() > 4)
                    <p class="small text-muted mb-0">Este paciente tiene más citas registradas.</p>
                @endif
                <a class="btn btn-outline-secondary" href="{{ route('pacientes.historial', $paciente) }}">Ir al historial del paciente</a>
            </div>
        </div>
    </div>
</div>
