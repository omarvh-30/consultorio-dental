@extends('layouts.app')

@section('content')
@php
    $estados = [
        'programada' => ['Programada', 'Programadas'],
        'atendida' => ['Atendida', 'Atendidas'],
        'cancelada' => ['Cancelada', 'Canceladas'],
    ];

    $indicadores = [
        ['Pacientes registrados', $totalPacientes, 'fa-users', 'principal'],
        ['Citas de hoy', $citasHoy->count(), 'fa-calendar-day', 'principal'],
        ['Ortodoncias activas', $ortodonciaActiva, null, 'ortodoncia'],
        ['Prótesis activas', $protesisActiva, 'fa-teeth-open', 'protesis'],
        ['Limpiezas activas', $limpiezasActivas, 'fa-spray-can-sparkles', 'limpieza'],
        ['Pacientes con aparatos ortopédicos', $pacientesConGuarda, null, 'guarda'],
    ];
@endphp

<div class="clinic-dashboard container py-4">
    <header class="clinic-dashboard__hero">
        <div>
            <p class="clinic-dashboard__date">
                <i class="bi bi-calendar3" aria-hidden="true"></i>
                <time datetime="{{ $hoy->toDateString() }}">
                    {{ ucfirst($hoy->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY')) }}
                </time>
            </p>
            <h1>Panel Clínico OrthoCare</h1>

            <div class="clinic-dashboard__hero-actions d-flex flex-wrap gap-2">
                <a href="{{ route('citas.create') }}" class="btn btn-primary">
                    <i class="bi bi-calendar-plus me-1" aria-hidden="true"></i> Agendar cita
                </a>
                <a href="{{ route('pacientes.create') }}" class="btn btn-outline-primary">
                    <i class="bi bi-person-plus me-1" aria-hidden="true"></i> Nuevo paciente
                </a>
            </div>
        </div>

        <section class="clinic-dashboard__next" aria-labelledby="dashboard-next-title">
            <h2 id="dashboard-next-title">
                <i class="bi bi-clock me-1" aria-hidden="true"></i> Próxima cita
            </h2>

            @if ($proximaCita)
                <time class="clinic-dashboard__next-time" datetime="{{ $proximaCita->fecha_hora->toIso8601String() }}">
                    {{ $proximaCita->fecha_hora->format('H:i') }}
                </time>
                <p class="clinic-dashboard__next-date">
                    {{ $proximaCita->fecha_hora->isSameDay($hoy)
                        ? 'Hoy'
                        : ucfirst($proximaCita->fecha_hora->locale('es')->isoFormat('dddd D [de] MMMM')) }}
                </p>
                <a class="clinic-dashboard__next-patient" href="{{ \App\Support\ConsultaAgenda::odontograma($proximaCita) }}">
                    {{ $proximaCita->paciente->nombre }}
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
                <p class="clinic-dashboard__next-date">{{ $proximaCita->motivo }}</p>
            @else
                <p class="mb-0">Sin citas próximas programadas.</p>
            @endif
        </section>
    </header>

    <dl class="clinic-dashboard__metrics" aria-label="Resumen del consultorio">
        @foreach ($indicadores as [$etiqueta, $valor, $icono, $tono])
            <div class="clinic-dashboard__metric clinic-dashboard__tone--{{ $tono }}">
                <span class="clinic-dashboard__icon" aria-hidden="true">
                    @if ($tono === 'ortodoncia')
                        <x-ortodoncia-icon class="bg-transparent border-0 p-0"/>
                    @elseif ($tono === 'guarda')
                        <x-guarda-icon />
                    @else
                        <i class="fa-solid {{ $icono }}"></i>
                    @endif
                </span>
                <dt>{{ $etiqueta }}</dt>
                <dd>{{ number_format($valor) }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="clinic-dashboard__content">
        <section class="clinic-dashboard__panel clinic-dashboard__agenda" aria-labelledby="dashboard-agenda-title">
            <div class="clinic-dashboard__panel-header">
                <h2 id="dashboard-agenda-title"><i class="bi bi-calendar-week" aria-hidden="true"></i> Agenda de hoy</h2>
                <a href="{{ route('citas.calendario') }}" class="clinic-dashboard__section-link">
                    Ver agenda <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>

            @if ($citasHoy->isNotEmpty())
                <div class="clinic-dashboard__breakdown">
                    <div class="clinic-dashboard__segments" aria-hidden="true">
                        @foreach ($estados as $estado => $etiquetas)
                            @if ($citasPorEstado->has($estado))
                                <span class="clinic-dashboard__status--{{ $estado }}"
                                      style="flex-grow: {{ $citasPorEstado[$estado]->count() }}"></span>
                            @endif
                        @endforeach
                    </div>
                    <ul class="clinic-dashboard__legend">
                        @foreach ($estados as $estado => [, $etiquetaPlural])
                            <li class="clinic-dashboard__status--{{ $estado }}">
                                <span class="clinic-dashboard__dot" aria-hidden="true"></span>
                                {{ $etiquetaPlural }} <strong>{{ $citasPorEstado->get($estado)?->count() ?? 0 }}</strong>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <ul class="clinic-dashboard__timeline">
                    @foreach ($citasHoy as $cita)
                        <li class="clinic-dashboard__status--{{ $cita->estado }}">
                            <a href="{{ \App\Support\ConsultaAgenda::odontograma($cita) }}" class="clinic-dashboard__appointment">
                                <time datetime="{{ $cita->fecha_hora->toIso8601String() }}">{{ $cita->fecha_hora->format('H:i') }}</time>
                                <span class="clinic-dashboard__appointment-details">
                                    <strong>{{ $cita->paciente->nombre }}</strong>
                                    <span>{{ $cita->motivo }}</span>
                                </span>
                                <span class="clinic-dashboard__status">{{ $estados[$cita->estado][0] }}</span>
                                <i class="bi bi-chevron-right clinic-dashboard__chevron" aria-hidden="true"></i>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="clinic-dashboard__empty">Hoy no hay citas registradas.</p>
            @endif
        </section>

        <section class="clinic-dashboard__panel clinic-dashboard__shortcuts" aria-labelledby="dashboard-shortcuts-title">
            <div class="clinic-dashboard__panel-header">
                <h2 id="dashboard-shortcuts-title">Accesos clínicos</h2>
            </div>

            <div class="clinic-dashboard__shortcut-list">
                <button type="button" class="clinic-dashboard__shortcut clinic-dashboard__tone--ortodoncia"
                        data-bs-toggle="modal" data-bs-target="#modalBuscarPaciente"
                        data-patient-title="Seleccionar paciente para el odontograma"
                        data-patient-url="{{ route('pacientes.odontograma', ['paciente' => 'PACIENTE_ID']) }}">
                    <span class="clinic-dashboard__icon" aria-hidden="true"><i class="fa-solid fa-tooth"></i></span>
                    <span><strong>Atención clínica</strong><small>Abre el odontograma</small></span>
                    <i class="bi bi-chevron-right clinic-dashboard__chevron" aria-hidden="true"></i>
                </button>
                <button type="button" class="clinic-dashboard__shortcut clinic-dashboard__tone--limpieza"
                        data-bs-toggle="modal" data-bs-target="#modalBuscarPaciente"
                        data-patient-title="Seleccionar paciente para el expediente"
                        data-patient-url="{{ route('pacientes.expediente', ['paciente' => 'PACIENTE_ID']) }}">
                    <span class="clinic-dashboard__icon" aria-hidden="true"><i class="fa-solid fa-file-medical"></i></span>
                    <span><strong>Expediente clínico</strong><small>Consulta el historial</small></span>
                    <i class="bi bi-chevron-right clinic-dashboard__chevron" aria-hidden="true"></i>
                </button>
            </div>
        </section>

        <section class="clinic-dashboard__panel clinic-dashboard__pending" aria-labelledby="dashboard-pending-title">
            <div class="clinic-dashboard__panel-header">
                <h2 id="dashboard-pending-title"><i class="bi bi-bell" aria-hidden="true"></i> Pendientes clínicos</h2>
            </div>

            @if ($alertasEvolucionPendiente->isEmpty() && $citasPendientesHoy->isEmpty())
                <p class="clinic-dashboard__empty">Todo al día por hoy.</p>
            @else
                <ul class="clinic-dashboard__pending-list">
                    @foreach ($alertasEvolucionPendiente as $alerta)
                        <li>
                            <a href="{{ route('evolucion.create', $alerta) }}" class="clinic-dashboard__pending-link clinic-dashboard__status--cancelada">
                                <span class="clinic-dashboard__icon" aria-hidden="true"><i class="bi bi-file-earmark-medical"></i></span>
                                <span>
                                    <strong>{{ $alerta->paciente->nombre }}</strong>
                                    <small>Evolución clínica pendiente</small>
                                </span>
                            </a>
                        </li>
                    @endforeach
                    @foreach ($citasPendientesHoy as $cita)
                        <li>
                            <a href="{{ \App\Support\ConsultaAgenda::odontograma($cita) }}" class="clinic-dashboard__pending-link clinic-dashboard__status--programada">
                                <span class="clinic-dashboard__icon" aria-hidden="true"><i class="bi bi-clock"></i></span>
                                <span>
                                    <strong>{{ $cita->paciente->nombre }}</strong>
                                    <small>Por atender · {{ $cita->fecha_hora->format('H:i') }}</small>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>

<div class="modal fade" id="modalBuscarPaciente" tabindex="-1" aria-labelledby="tituloModalBuscarPaciente" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="tituloModalBuscarPaciente" class="modal-title fs-5">Seleccionar paciente</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <label for="buscarPaciente" class="form-label">Nombre del paciente</label>
                <input type="search" id="buscarPaciente" class="form-control mb-3" autocomplete="off">
                <p id="estadoBuscarPaciente" class="small text-muted mb-2" role="status"></p>
                <div id="listaPacientes" class="list-group"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const modal = document.getElementById('modalBuscarPaciente');
        const input = document.getElementById('buscarPaciente');
        const status = document.getElementById('estadoBuscarPaciente');
        const list = document.getElementById('listaPacientes');
        let patientUrl;
        let timer;
        let pending;

        function clearSearch() {
            clearTimeout(timer);
            pending?.abort();
            list.replaceChildren();
        }

        modal.addEventListener('show.bs.modal', event => {
            const trigger = event.relatedTarget;
            patientUrl = trigger.dataset.patientUrl;
            document.getElementById('tituloModalBuscarPaciente').textContent = trigger.dataset.patientTitle;
            input.value = '';
            status.textContent = 'Escribe al menos dos letras.';
            clearSearch();
        });

        modal.addEventListener('shown.bs.modal', () => input.focus());
        modal.addEventListener('hide.bs.modal', clearSearch);

        input.addEventListener('input', () => {
            clearSearch();
            const query = input.value.trim();

            if (query.length < 2) {
                status.textContent = 'Escribe al menos dos letras.';
                return;
            }

            status.textContent = 'Buscando…';
            timer = setTimeout(async () => {
                const controller = new AbortController();
                pending = controller;
                const url = new URL(@js(url('/buscar-pacientes')));
                url.searchParams.set('q', query);

                try {
                    const response = await fetch(url, { signal: controller.signal });
                    if (!response.ok) throw new Error();
                    const patients = await response.json();
                    if (controller.signal.aborted) return;

                    status.textContent = patients.length ? '' : 'Sin pacientes que coincidan.';
                    for (const patient of patients) {
                        const link = document.createElement('a');
                        link.href = patientUrl.replace('PACIENTE_ID', encodeURIComponent(patient.id));
                        link.className = 'list-group-item list-group-item-action';
                        link.textContent = patient.nombre;
                        list.append(link);
                    }
                } catch {
                    if (!controller.signal.aborted) {
                        status.textContent = 'No se pudo buscar. Intenta escribir de nuevo.';
                    }
                }
            }, 250);
        });
    })();
</script>
@endpush
