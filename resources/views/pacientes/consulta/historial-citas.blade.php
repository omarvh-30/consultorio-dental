<section @class(['consulta-historial', 'record-panel' => ! ($historialEnModal ?? false)])
         aria-labelledby="{{ ($historialEnModal ?? false) ? 'consulta-historial-titulo' : 'paciente-historial-citas' }}">
    @unless ($historialEnModal ?? false)
        <h2 id="paciente-historial-citas">
            <i class="bi bi-calendar-check" aria-hidden="true"></i> Citas y notas clínicas
        </h2>
    @endunless

    @if ($citasHistorial->isEmpty())
        <p class="record-panel__body text-muted">Este paciente aún no tiene citas registradas.</p>
    @else
        <ol class="consulta-historial__lista" role="list">
            @foreach ($citasHistorial as $cita)
                <li>
                    <article class="consulta-historial__cita">
                        <header class="consulta-historial__encabezado">
                            <span class="consulta-historial__icono" aria-hidden="true">
                                <i class="bi bi-calendar-event"></i>
                            </span>
                            <div class="consulta-historial__motivo">
                                <h3 class="h6 mb-1">
                                    <a href="{{ route('citas.show', $cita) }}" class="record-identity__name">
                                        {{ $cita->motivo }}
                                    </a>
                                </h3>
                                <time class="small text-muted" datetime="{{ $cita->fecha_hora->toIso8601String() }}">
                                    {{ $cita->fecha_hora->format('d/m/Y H:i') }}
                                </time>
                            </div>
                            <x-appointment-status :status="$cita->estado" />
                        </header>

                        <div class="consulta-historial__contenido">
                            <dl class="record-facts record-facts--single">
                                <div>
                                    <dt>Observaciones de la cita</dt>
                                    <dd class="record-notes">{{ $cita->observaciones ?: 'Sin observaciones' }}</dd>
                                </div>
                            </dl>

                            <section class="consulta-historial__nota" aria-labelledby="historial-nota-{{ ($historialEnModal ?? false) ? 'modal-' : '' }}{{ $cita->id }}">
                                <h4 class="h6 fw-semibold mb-2" id="historial-nota-{{ ($historialEnModal ?? false) ? 'modal-' : '' }}{{ $cita->id }}">
                                    <i class="bi bi-file-medical me-1" aria-hidden="true"></i> Nota clínica
                                </h4>
                                @if ($cita->estado === 'cancelada')
                                    <p class="small text-muted mb-0">Se canceló la cita.</p>
                                @elseif ($cita->tieneNotaClinica())
                                    <dl class="record-facts record-facts--single">
                                        @include('citas.datos-evolucion', ['evolucion' => $cita->evolucion])
                                    </dl>
                                @else
                                    <p class="small text-muted mb-0">Sin nota clínica registrada.</p>
                                @endif
                            </section>
                        </div>

                        <footer class="consulta-historial__acciones">
                            @include('pacientes.consulta.seguimientos', ['citaSeguimientos' => $cita, 'contextoSeguimientos' => $contextoHistorial ?? []])
                            <a class="btn btn-outline-secondary btn-sm"
                               href="{{ \App\Support\ConsultaAgenda::odontograma($cita, $contextoHistorial ?? ['agenda_origen' => 'paciente']) }}">
                                <i class="fa-solid fa-teeth-open me-1" aria-hidden="true"></i> Abrir en odontograma
                            </a>
                        </footer>
                    </article>
                </li>
            @endforeach
        </ol>
    @endif
</section>
