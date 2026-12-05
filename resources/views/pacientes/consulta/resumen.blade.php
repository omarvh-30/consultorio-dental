<section class="card border-0 shadow-sm mb-3" id="consulta-cita" aria-labelledby="consulta-titulo">
    <div class="card-body">
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="small text-muted">{{ $citaConsulta->fecha_hora->format('d/m/Y · H:i') }}</span>
                    <x-appointment-status :status="$citaConsulta->estado" />
                </div>
                <h2 id="consulta-titulo" class="h5 mb-1">{{ $citaConsulta->motivo }}</h2>
                @if ($citaConsulta->observaciones)
                    <p class="small text-muted text-break mb-0">{{ $citaConsulta->observaciones }}</p>
                @endif
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if ($citaConsulta->evolucion || $citaConsulta->estado !== 'cancelada')
                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#consulta-nota">
                        <i class="bi bi-file-medical me-1" aria-hidden="true"></i>
                        {{ $citaConsulta->evolucion ? 'Ver nota clínica' : 'Registrar nota clínica' }}
                    </button>
                @endif
                @if ($citaConsulta->estado === 'programada')
                    <form method="POST" action="{{ route('citas.atender', $citaConsulta) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="desde_consulta" value="1">
                        @include('citas.partials.contexto-agenda', ['contextoAgenda' => $contextoConsulta])
                        <button type="submit" class="btn btn-outline-success btn-sm">
                            <i class="bi bi-check2 me-1" aria-hidden="true"></i> Marcar como atendida
                        </button>
                    </form>
                @endif
            </div>
        </div>
        @include('pacientes.consulta.seguimientos', ['citaSeguimientos' => $citaConsulta, 'contextoSeguimientos' => $contextoConsulta])
    </div>
</section>

@if ($citaConsulta->evolucion || $citaConsulta->estado !== 'cancelada')
    @include('pacientes.consulta.nota')
@endif
