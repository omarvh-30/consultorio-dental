<section class="consulta-historial"
         aria-labelledby="{{ ($historialEnModal ?? false) ? 'consulta-historial-titulo' : 'paciente-historial-citas' }}">
    @unless ($historialEnModal ?? false)
        <h2 class="h5 mb-3" id="paciente-historial-citas">
            <i class="bi bi-calendar-check me-1" aria-hidden="true"></i> Citas del paciente
        </h2>
    @endunless

    @if ($citasHistorial->isEmpty())
        <p class="record-panel__body text-muted">Este paciente aún no tiene citas registradas.</p>
    @else
        <ol class="record-history consulta-historial__lista" role="list">
            @foreach ($citasHistorial as $cita)
                <li>
                    <div class="record-history__heading">
                        <div>
                            <h3>
                                <a href="{{ route('citas.show', $cita) }}" class="record-identity__name">
                                    {{ $cita->motivo }}
                                </a>
                            </h3>
                            <time class="record-identity__caption" datetime="{{ $cita->fecha_hora->toIso8601String() }}">
                                {{ $cita->fecha_hora->format('d/m/Y H:i') }}
                            </time>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <x-appointment-status :status="$cita->estado" />
                            @if ($cita->tienePdfClinico())
                                @include('pacientes.partials.menu-pdf-tratamiento', [
                                    'etiquetaPdf' => 'PDF de la cita',
                                    'urlPdf' => route('citas.pdf', $cita),
                                ])
                            @endif
                        </div>
                    </div>

                    @if ($cita->estado === 'cancelada')
                        <p class="record-identity__caption mt-2 mb-0">Se canceló la cita.</p>
                    @elseif ($cita->evolucion)
                        <dl class="record-facts record-facts--notes">
                            @include('citas.datos-evolucion', ['evolucion' => $cita->evolucion])
                        </dl>
                    @else
                        <p class="record-identity__caption mt-2">Sin nota clínica registrada.</p>
                    @endif
                    @include('pacientes.consulta.seguimientos', ['citaSeguimientos' => $cita, 'contextoSeguimientos' => $contextoHistorial ?? []])
                </li>
            @endforeach
        </ol>
    @endif
</section>
