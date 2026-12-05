<section @class(['consulta-cita', 'shadow-sm', 'consulta-cita--'.$citaConsulta->estado])
         id="consulta-cita" aria-labelledby="consulta-titulo">
    <div class="consulta-cita__datos">
        <header class="consulta-cita__encabezado consulta-cita__encabezado--estado d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="h5 mb-0" id="consulta-titulo">
                <i class="bi bi-calendar-event me-1" aria-hidden="true"></i> Datos de la cita
            </h2>
            <x-appointment-status :status="$citaConsulta->estado" />
        </header>

        <div class="consulta-cita__contenido">
            <dl class="record-facts record-facts--single p-0 gap-2">
                <div>
                    <dt>Fecha y hora</dt>
                    <dd>
                        <time datetime="{{ $citaConsulta->fecha_hora->toIso8601String() }}">
                            {{ $citaConsulta->fecha_hora->format('d/m/Y · H:i') }}
                        </time>
                    </dd>
                </div>
                <div>
                    <dt>Motivo</dt>
                    <dd class="fw-semibold">{{ $citaConsulta->motivo }}</dd>
                </div>
                <div>
                    <dt>Observaciones</dt>
                    <dd class="record-notes">{{ $citaConsulta->observaciones ?: 'Sin observaciones' }}</dd>
                </div>
            </dl>

            @include('pacientes.consulta.seguimientos', ['citaSeguimientos' => $citaConsulta, 'contextoSeguimientos' => $contextoConsulta])

            @if ($citaConsulta->estado === 'programada')
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <form method="POST" action="{{ route('citas.atender', $citaConsulta) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="desde_consulta" value="1">
                        @include('citas.partials.contexto-agenda', ['contextoAgenda' => $contextoConsulta])
                        <button type="submit" class="btn btn-outline-success btn-sm">
                            <i class="bi bi-check2 me-1" aria-hidden="true"></i> Marcar como atendida
                        </button>
                    </form>
                    <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#consulta-cancelar">
                        <i class="bi bi-x-circle me-1" aria-hidden="true"></i> Cancelar cita
                    </button>
                </div>
            @endif
        </div>
    </div>

    <section class="consulta-cita__nota" id="consulta-nota-registrada" aria-labelledby="consulta-nota-encabezado">
        <header class="consulta-cita__encabezado d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="h5 mb-0" id="consulta-nota-encabezado">
                <i class="bi bi-file-medical me-1" aria-hidden="true"></i> Nota clínica
            </h2>
            @if ($citaConsulta->tienePdfClinico())
                @include('pacientes.partials.menu-pdf-tratamiento', [
                    'etiquetaPdf' => 'PDF de la cita',
                    'urlPdf' => route('citas.pdf', $citaConsulta),
                ])
            @endif
        </header>

        <div class="consulta-cita__contenido">
            @if ($citaConsulta->estado === 'cancelada')
                <p class="small mb-0">Se canceló la cita.</p>
            @elseif ($citaConsulta->evolucion)
                <dl class="record-facts record-facts--single record-facts--notes p-0 gap-2">
                    @include('citas.datos-evolucion', ['evolucion' => $citaConsulta->evolucion])
                </dl>
                @if ($citaConsulta->evolucion->firma)
                    <figure class="mt-3 mb-0">
                        <figcaption class="small text-muted mb-1">Firma del paciente</figcaption>
                        <img class="consulta-cita__firma img-fluid border rounded bg-white"
                             src="{{ $citaConsulta->evolucion->firma->firma_base64 }}" alt="Firma del paciente">
                    </figure>
                @endif
            @else
                <p class="small text-muted mb-2">Sin nota clínica</p>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#consulta-nota">
                    <i class="bi bi-pencil me-1" aria-hidden="true"></i> Registrar nota clínica
                </button>
            @endif
        </div>
    </section>
</section>

@if (!$citaConsulta->evolucion && $citaConsulta->estado !== 'cancelada')
    @include('pacientes.consulta.nota')
@endif

@if ($citaConsulta->estado === 'programada')
    @include('pacientes.consulta.cancelar')
@endif
