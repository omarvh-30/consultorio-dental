@extends('layouts.app')

@section('content')
<div class="agenda container-fluid py-4 px-3 px-lg-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <h1 class="h3 header-title mb-0">
            <i class="fa-solid fa-calendar-days me-2 text-primary" aria-hidden="true"></i>
            Agenda de citas
        </h1>
        <div class="d-flex flex-wrap gap-2">
            @include('citas.partials.vistas-agenda', [
                'vistaActual' => 'calendario',
                'urlCalendario' => route('citas.calendario', array_filter(['fecha' => $fechaAgenda, 'vista' => $vistaAgenda])),
                'urlLista' => route('citas.index', array_filter(['fecha' => $fechaAgenda, 'estado' => $estadoAgenda])),
            ])
            <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#agenda-iphone">
                <i class="bi bi-phone me-1" aria-hidden="true"></i> Agenda en iPhone
            </button>
            <a id="agenda-nueva-cita" href="{{ route('citas.create', ['agenda_origen' => 'calendario', 'agenda_fecha' => $fechaAgenda, 'agenda_vista' => $vistaAgenda]) }}" class="btn btn-outline-primary">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Agendar cita
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    <div class="agenda-panel card shadow-soft">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <ul class="agenda-legend list-unstyled d-flex flex-wrap gap-3 mb-0" aria-label="Estados de las citas">
                    @foreach (\App\Models\Cita::ESTADOS as $valor => $nombre)
                        <li class="agenda-{{ $valor }}">{{ $nombre }}</li>
                    @endforeach
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <label for="agenda-estado" class="form-label small mb-0">Estado</label>
                    <select id="agenda-estado" class="form-select form-select-sm" aria-controls="calendar">
                        <option value="">Todos los estados</option>
                        @foreach (\App\Models\Cita::ESTADOS as $valor => $nombre)
                            <option value="{{ $valor }}" @selected($estadoAgenda === $valor)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <p id="agenda-error" class="alert alert-danger mb-3" role="alert" hidden>
                No se pudieron cargar las citas. Vuelve a intentar recargando la página.
            </p>
            <div id="calendar"></div>
        </div>
    </div>
</div>

<div class="modal fade" id="agenda-iphone" tabindex="-1" aria-labelledby="agenda-iphone-titulo"
     @if (session('mostrar_agenda_iphone') || $errors->has('clave_suscripcion')) data-mostrar-al-abrir @endif>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="agenda-iphone-titulo">Agenda en iPhone</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p>Suscríbete una vez. Las nuevas citas, los cambios de hora y las cancelaciones se reflejan cuando Calendario consulta de nuevo el enlace. Las citas se gestionan en el sistema.</p>

                <h3 class="h6">Con detalles de la cita</h3>
                @if ($enlaceAgendaConDetalles)
                    <details class="mb-3" @if (session('mostrar_agenda_iphone')) open @endif>
                        <summary>Ver enlace y credenciales para iPhone</summary>
                        <div class="d-grid gap-2 mt-2">
                            <label for="agenda-iphone-detalles" class="form-label mb-0">Enlace de suscripción</label>
                            <input type="text" class="form-control" id="agenda-iphone-detalles" value="{{ $enlaceAgendaConDetalles }}" readonly spellcheck="false">
                            <p class="small text-muted mb-0">En el iPhone, abre Calendario, toca Calendarios y elige Agregar calendario de suscripción. Pega el enlace y, cuando Calendario te pida credenciales, usa estos datos.</p>
                            <div><strong>Usuario</strong> <code>agenda</code></div>
                            <label for="agenda-iphone-clave" class="form-label mb-0">Contraseña de esta suscripción</label>
                            <input type="text" class="form-control" id="agenda-iphone-clave" value="{{ $claveAgenda }}" readonly spellcheck="false">
                        </div>
                    </details>
                    <form method="POST" action="{{ route('citas.suscripcion.detalles.revocar') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm">Desactivar agenda con detalles</button>
                    </form>
                @else
                    <p class="small text-muted">Calendario mostrará el nombre, el grupo y el estado de la cita, con el motivo en la descripción. Esta suscripción usa su propia contraseña.</p>
                    <form method="POST" action="{{ route('citas.suscripcion.detalles.activar') }}">
                        @csrf
                        <label for="clave-suscripcion" class="form-label">Contraseña para el calendario (opcional)</label>
                        <input type="password" id="clave-suscripcion" name="clave_suscripcion" autocomplete="new-password"
                               minlength="16" maxlength="128" aria-describedby="ayuda-clave-suscripcion"
                               @class(['form-control', 'is-invalid' => $errors->has('clave_suscripcion')])>
                        @error('clave_suscripcion')
                            <p class="invalid-feedback mb-0" role="alert">{{ $message }}</p>
                        @enderror
                        <p class="form-text mb-3" id="ayuda-clave-suscripcion">Elige una contraseña de 16 a 128 caracteres, distinta a la del sistema, o deja el campo vacío para generar una.</p>
                        <button type="submit" class="btn btn-primary">Activar agenda con detalles</button>
                    </form>
                @endif

                <details class="border-top pt-3 mt-3" @if ($enlaceAgenda && !$enlaceAgendaConDetalles) open @endif>
                    <summary class="fw-semibold">Solo horarios</summary>
                    <div class="mt-2">
                        @if ($enlaceAgenda)
                            <label for="agenda-iphone-enlace" class="form-label">Enlace de suscripción</label>
                            <input type="text" class="form-control mb-2" id="agenda-iphone-enlace" value="{{ $enlaceAgenda }}" readonly spellcheck="false">
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn btn-outline-primary btn-sm" href="{{ preg_replace('/^https?:/', 'webcal:', $enlaceAgenda) }}">Abrir en Calendario</a>
                                <form method="POST" action="{{ route('citas.suscripcion.revocar') }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Desactivar enlace</button>
                                </form>
                            </div>
                        @else
                            <form method="POST" action="{{ route('citas.suscripcion.activar') }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-primary btn-sm">Generar enlace de horarios</button>
                            </form>
                        @endif
                    </div>
                </details>
            </div>
        </div>
    </div>
</div>

<div class="offcanvas offcanvas-end" id="agenda-cita" tabindex="-1" aria-labelledby="agenda-cita-titulo"
     style="--bs-offcanvas-width: min(100vw, 26rem)">
    <div class="offcanvas-header">
        <h2 class="offcanvas-title fs-5" id="agenda-cita-titulo">Cita seleccionada</h2>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
    </div>
    <div class="offcanvas-body">
        <p id="agenda-cita-fecha" class="text-muted mb-1"></p>
        <h3 id="agenda-cita-paciente" class="h4"></h3>
        <p id="agenda-cita-estado" class="small text-muted mb-3"></p>
        <p id="agenda-cita-motivo" class="text-break mb-4"></p>
        <div class="d-grid gap-2">
            <a id="agenda-cita-consulta" class="btn btn-primary">Atender consulta</a>
            <a id="agenda-cita-detalle" class="btn btn-outline-secondary">Ver detalle de la cita</a>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .agenda {
        --agenda-programada: #946200;
        --agenda-atendida: var(--accent-success);
        --agenda-cancelada: var(--accent-danger);
        color: var(--text-main);
    }

    [data-bs-theme="dark"] .agenda {
        --agenda-programada: var(--accent-warning);
    }

    .agenda-panel {
        background: var(--bg-card);
        border-color: var(--border-soft);
        color: inherit;
    }

    .agenda-programada { --agenda-status: var(--agenda-programada); }
    .agenda-atendida { --agenda-status: var(--agenda-atendida); }
    .agenda-cancelada { --agenda-status: var(--agenda-cancelada); }

    .agenda-legend {
        color: var(--text-muted);
        font-size: .875rem;
    }

    .agenda-legend li {
        display: flex;
        align-items: center;
        gap: .4rem;
    }

    .agenda-legend li::before {
        content: '';
        width: .625rem;
        height: .625rem;
        border-radius: .2rem;
        background: var(--agenda-status);
    }

    #calendar {
        --fc-border-color: var(--border-soft);
        --fc-page-bg-color: var(--bg-card);
        --fc-neutral-bg-color: var(--bg-soft);
        --fc-today-bg-color: color-mix(in srgb, var(--accent-primary) 10%, var(--bg-card));
        --fc-now-indicator-color: var(--accent-danger);
    }

    #calendar .fc-toolbar {
        flex-wrap: wrap;
        gap: .75rem;
    }

    #calendar .fc-toolbar-title {
        font-size: clamp(1rem, 2vw, 1.375rem);
        font-weight: 600;
    }

    #calendar .fc-button-primary {
        background: var(--bg-soft);
        border-color: var(--border-control, var(--border-soft));
        color: var(--text-main);
    }

    #calendar .fc-button-primary:not(:disabled):is(:hover, .fc-button-active) {
        background: color-mix(in srgb, var(--accent-primary) 16%, var(--bg-card));
        border-color: var(--accent-primary);
    }

    #calendar :is(.fc-button, .agenda-event, .fc-more-link):focus-visible {
        outline: 2px solid var(--accent-primary);
        outline-offset: -2px;
    }

    #calendar .fc-col-header-cell {
        background: var(--bg-soft);
    }

    #calendar :is(.fc-col-header-cell-cushion, .fc-daygrid-day-number) {
        color: var(--text-main);
    }

    #calendar .fc-timegrid-slot {
        height: 2rem;
    }

    #calendar .fc-timegrid-slot-label {
        color: var(--text-muted);
        font-size: .8rem;
    }

    #calendar .agenda-event {
        --agenda-event-color: var(--agenda-status, var(--accent-primary));
        background: color-mix(in srgb, var(--agenda-event-color) 10%, var(--bg-card));
        border: 1px solid color-mix(in srgb, var(--agenda-event-color) 30%, var(--bg-card));
        border-inline-start: 3px solid var(--agenda-event-color);
        border-radius: .375rem;
        color: var(--text-main);
        overflow: hidden;
        text-decoration: none;
    }

    #calendar .agenda-event:is(:hover, :focus-visible) {
        background: color-mix(in srgb, var(--agenda-event-color) 18%, var(--bg-card));
    }

    #calendar .agenda-event .fc-event-main {
        color: inherit;
    }

    #calendar .fc-timegrid-event.agenda-event {
        margin-inline-end: .2rem;
    }

    .fc-timegrid-event .agenda-event-content {
        container-type: inline-size;
        padding-inline: .2rem;
    }

    .agenda-event-content {
        padding: .2rem .35rem;
        font-size: .8125rem;
        line-height: 1.2;
    }

    .agenda-event-content > * {
        display: block;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .agenda-event-time,
    .agenda-event-reason {
        color: var(--text-muted);
        font-size: .75rem;
    }

    .agenda-event-time {
        font-variant-numeric: tabular-nums;
    }

    .agenda-event-name {
        font-weight: 600;
    }

    @container (max-width: 5rem) {
        .agenda-event-time {
            font-size: .6875rem;
        }

        .agenda-event-name {
            display: -webkit-box;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 2;
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .agenda-event-reason {
            display: none;
        }
    }

    .agenda-event-compact {
        display: flex;
        align-items: center;
        gap: .3rem;
    }

    .agenda-event-compact .agenda-event-time {
        flex: none;
    }

    #calendar .fc-more-link {
        color: var(--accent-primary);
        font-size: .8125rem;
        font-weight: 600;
    }

    #calendar .fc-popover {
        color: var(--text-main);
        box-shadow: var(--bs-box-shadow);
    }

    @media (max-width: 767.98px) {
        #calendar .fc-toolbar-chunk:nth-child(2) {
            order: -1;
            width: 100%;
        }

        #calendar .fc-button {
            padding: .35rem .55rem;
            font-size: .875rem;
        }
    }

    @media (max-width: 991.98px) {
        #calendar :is(.fc-timeGridWeek-view, .fc-dayGridMonth-view) {
            overflow-x: auto;
        }

        #calendar .fc-dayGridMonth-view > table {
            min-width: 44rem;
        }

        #calendar .fc-timeGridWeek-view > table {
            min-width: 62rem;
        }
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.8/locales/es.global.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const error = document.getElementById('agenda-error');
        const suscripcionActiva = document.querySelector('#agenda-iphone[data-mostrar-al-abrir]');
        if (suscripcionActiva) bootstrap.Modal.getOrCreateInstance(suscripcionActiva).show();

        if (typeof FullCalendar === 'undefined') {
            error.hidden = false;
            return;
        }

        const statusLabels = @js(\App\Models\Cita::ESTADOS);
        const compactScreen = window.matchMedia('(max-width: 767.98px)').matches;
        const timeFormat = { hour: '2-digit', minute: '2-digit', hour12: false };

        const panel = document.getElementById('agenda-cita');
        const enlaceLista = document.querySelector('[aria-label="Vistas de la agenda"] a:last-child');
        const filtroEstado = document.getElementById('agenda-estado');
        const enlaceAlta = document.getElementById('agenda-nueva-cita');
        const consulta = document.getElementById('agenda-cita-consulta');
        const fechaLocal = fecha => [
            fecha.getFullYear(),
            String(fecha.getMonth() + 1).padStart(2, '0'),
            String(fecha.getDate()).padStart(2, '0'),
        ].join('-');
        const conParametros = (href, parametros) => {
            const url = new URL(href);
            Object.entries(parametros).forEach(([clave, valor]) => {
                if (valor) url.searchParams.set(clave, valor);
                else url.searchParams.delete(clave);
            });
            return url.href;
        };

        const calendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
            initialDate: @js($fechaAgenda) || undefined,
            initialView: @js($vistaAgenda) || (compactScreen ? 'timeGridDay' : 'timeGridWeek'),
            locale: 'es',
            firstDay: 1,
            height: 'clamp(30rem, 76vh, 48rem)',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay',
            },
            buttonText: { today: 'Hoy', month: 'Mes', week: 'Semana', day: 'Día' },
            events: {
                url: @js(route('citas.json')),
                extraParams: () => filtroEstado.value ? { estado: filtroEstado.value } : {},
            },
            loading(isLoading) {
                if (isLoading) error.hidden = true;
            },
            eventSourceFailure() {
                error.hidden = false;
            },

            allDaySlot: false,
            nowIndicator: true,
            scrollTime: '08:00:00',
            slotDuration: '00:30:00',
            slotLabelFormat: timeFormat,
            slotEventOverlap: false,
            eventMinHeight: 40,
            displayEventEnd: false,
            eventTimeFormat: timeFormat,
            eventDisplay: 'block',
            eventOrder: 'start,title',
            dayMaxEvents: 3,
            moreLinkText: count => `+${count} ${count === 1 ? 'cita' : 'citas'}`,

            datesSet({ view }) {
                const fecha = fechaLocal(view.calendar.getDate());
                enlaceLista.href = conParametros(enlaceLista.href, { fecha, estado: filtroEstado.value });
                enlaceAlta.href = conParametros(enlaceAlta.href, { agenda_fecha: fecha, agenda_vista: view.type });
            },
            eventClick({ event, jsEvent, view }) {
                if (!window.bootstrap?.Offcanvas || !event.extendedProps.consulta) return;

                jsEvent.preventDefault();
                const { consulta: expediente, estado, motivo } = event.extendedProps;
                document.getElementById('agenda-cita-paciente').textContent = event.title;
                document.getElementById('agenda-cita-motivo').textContent = motivo;
                document.getElementById('agenda-cita-estado').textContent = statusLabels[estado];
                document.getElementById('agenda-cita-fecha').textContent = event.start.toLocaleString('es-MX', {
                    dateStyle: 'medium', timeStyle: 'short',
                });
                document.getElementById('agenda-cita-detalle').href = conParametros(event.url, {
                    agenda_origen: 'calendario', agenda_fecha: fechaLocal(view.calendar.getDate()), agenda_vista: view.type,
                });
                consulta.href = conParametros(expediente, {
                    agenda_origen: 'calendario', agenda_fecha: fechaLocal(view.calendar.getDate()), agenda_vista: view.type,
                });
                consulta.textContent = estado === 'programada' ? 'Atender consulta' : 'Ver en odontograma';
                const origen = jsEvent.currentTarget;
                panel.addEventListener('hidden.bs.offcanvas', () => origen?.focus(), { once: true });
                bootstrap.Offcanvas.getOrCreateInstance(panel).show();
            },

            eventClassNames({ event }) {
                return ['agenda-event', `agenda-${event.extendedProps.estado}`];
            },
            eventContent({ event, timeText, view }) {
                const compact = view.type === 'dayGridMonth';
                const { estado, motivo } = event.extendedProps;
                const details = [timeText, event.title, motivo, statusLabels[estado]].filter(Boolean).join(' · ');

                const content = document.createElement('div');
                content.className = compact ? 'agenda-event-content agenda-event-compact' : 'agenda-event-content';
                content.title = details;

                const lines = [
                    ['agenda-event-time', timeText],
                    ['agenda-event-name', event.title],
                    ['agenda-event-reason', compact ? null : motivo],
                    ['visually-hidden', statusLabels[estado]],
                ];

                for (const [className, text] of lines) {
                    if (!text) continue;

                    const line = document.createElement('span');
                    line.className = className;
                    line.textContent = text;
                    content.append(line);
                }

                return { domNodes: [content] };
            },
        });

        filtroEstado.addEventListener('change', () => {
            const estado = filtroEstado.value;
            window.history.replaceState(window.history.state, '', conParametros(window.location.href, { estado }));
            enlaceLista.href = conParametros(enlaceLista.href, { estado });
            calendar.refetchEvents();
        });
        calendar.render();
    });
</script>
@endpush
