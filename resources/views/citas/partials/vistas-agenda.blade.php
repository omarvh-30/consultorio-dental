<nav class="btn-group" aria-label="Vistas de la agenda">
    <a href="{{ $urlCalendario }}" class="btn {{ $vistaActual === 'calendario' ? 'btn-primary' : 'btn-outline-secondary' }}"
       @if ($vistaActual === 'calendario') aria-current="page" @endif>
        <i class="bi bi-calendar-week" aria-hidden="true"></i> Calendario
    </a>
    <a href="{{ $urlLista }}" class="btn {{ $vistaActual === 'lista' ? 'btn-primary' : 'btn-outline-secondary' }}"
       @if ($vistaActual === 'lista') aria-current="page" @endif>
        <i class="bi bi-list-ul" aria-hidden="true"></i> Lista
    </a>
</nav>
