<div class="modal fade" id="consulta-historial" tabindex="-1" aria-labelledby="consulta-historial-titulo">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="consulta-historial-titulo">Citas del paciente</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                @include('pacientes.consulta.historial-citas', ['citasHistorial' => $citasRecientes, 'contextoHistorial' => $contextoConsulta])
            </div>
            <div class="modal-footer">
                <a class="btn btn-outline-secondary" href="{{ route('pacientes.historial', $paciente) }}">Ver historial completo</a>
            </div>
        </div>
    </div>
</div>
