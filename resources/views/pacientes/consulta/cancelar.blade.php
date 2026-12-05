<div class="modal fade" id="consulta-cancelar" tabindex="-1" aria-labelledby="consulta-cancelar-titulo">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" action="{{ route('citas.cancelar', $citaConsulta) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="desde_consulta" value="1">
            @include('citas.partials.contexto-agenda', ['contextoAgenda' => $contextoConsulta])
            <div class="modal-header">
                <h2 class="modal-title fs-5 text-danger" id="consulta-cancelar-titulo">Cancelar cita</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0">La cita del {{ $citaConsulta->fecha_hora->format('d/m/Y a las H:i') }} quedará registrada como cancelada.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Mantener cita</button>
                <button type="submit" class="btn btn-danger">Confirmar cancelación</button>
            </div>
        </form>
    </div>
</div>
