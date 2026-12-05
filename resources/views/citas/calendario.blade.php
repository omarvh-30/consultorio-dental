@extends('layouts.app')

@section('content')
<div class="agenda container-fluid py-4 px-3 px-lg-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <h1 class="h3 header-title mb-0">
            <i class="fa-solid fa-calendar-days me-2 text-primary" aria-hidden="true"></i>
            Agenda de citas
        </h1>
        <a href="{{ route('citas.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Agendar cita
        </a>
    </div>

    <div class="agenda-panel card shadow-soft">
        <div class="card-body">
            <ul class="agenda-legend list-unstyled d-flex flex-wrap gap-3 mb-3" aria-label="Estados de las citas">
                <li class="agenda-programada">Programada</li>
                <li class="agenda-atendida">Atendida</li>
                <li class="agenda-cancelada">Cancelada</li>
            </ul>
            <p id="agenda-error" class="alert alert-danger mb-3" role="alert" hidden>
                No se pudieron cargar las citas. Vuelve a intentar recargando la página.
            </p>
            <div id="calendar"></div>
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
        if (typeof FullCalendar === 'undefined') {
            error.hidden = false;
            return;
        }

        const statusLabels = {
            programada: 'Programada',
            atendida: 'Atendida',
            cancelada: 'Cancelada',
        };
        const compactScreen = window.matchMedia('(max-width: 767.98px)').matches;
        const timeFormat = { hour: '2-digit', minute: '2-digit', hour12: false };

        const calendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
            initialView: compactScreen ? 'timeGridDay' : 'timeGridWeek',
            locale: 'es',
            firstDay: 1,
            height: 'clamp(30rem, 76vh, 48rem)',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay',
            },
            buttonText: { today: 'Hoy', month: 'Mes', week: 'Semana', day: 'Día' },
            events: @js(route('citas.json')),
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

        calendar.render();
    });
</script>
@endpush
