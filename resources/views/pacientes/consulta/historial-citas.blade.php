<section class="record-panel" aria-labelledby="paciente-historial-citas">
    <h2 id="paciente-historial-citas">
        <i class="bi bi-calendar-check" aria-hidden="true"></i> Historial de citas
    </h2>

    @if ($citasHistorial->isEmpty())
        <p class="record-panel__body text-muted">Este paciente aún no tiene citas registradas.</p>
    @else
        <ol class="record-history" role="list">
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
                        <x-appointment-status :status="$cita->estado" />
                    </div>

                    @if ($cita->evolucion)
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
