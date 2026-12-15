@extends('layouts.app')

@section('content')
<div class="container py-4">

    {{-- ===== HEADER ===== --}}
    <div class="page-heading d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 header-title mb-0">
                <i class="fa-solid fa-calendar-check me-2 text-primary"></i>
                Agenda de citas
            </h1>
        </div>

        @fragment('acciones-busqueda')
        <div class="d-flex flex-wrap gap-2" id="buscar-citas-acciones">
            @include('citas.partials.vistas-agenda', [
                'vistaActual' => 'lista',
                'urlCalendario' => route('citas.calendario', array_intersect_key($filtros, array_flip(['fecha', 'estado']))),
                'urlLista' => route('citas.index', $filtros),
            ])
            <a href="{{ route('citas.create', ['agenda_origen' => 'lista', 'agenda_filtros' => $filtros]) }}" class="btn btn-outline-primary">
                <i class="bi bi-calendar-plus" aria-hidden="true"></i> Nueva cita
            </a>
        </div>
        @endfragment
    </div>

    {{-- ===== ALERTA ===== --}}
    @if(session('success'))
        <div class="alert alert-success shadow-soft border-0">
            <i class="bi bi-check-circle me-1"></i>
            {{ session('success') }}
        </div>
    @endif

    @php
        $fechaActiva = isset($filtros['fecha']) ? \Carbon\CarbonImmutable::parse($filtros['fecha'])->format('d/m/Y') : '';
        $filtrosActivos = array_intersect_key([
            'q' => 'Búsqueda: ' . ($filtros['q'] ?? ''),
            'periodo' => $periodos[$filtros['periodo'] ?? ''] ?? '',
            'estado' => 'Estado: ' . ($estados[$filtros['estado'] ?? ''] ?? ''),
            'fecha' => 'Fecha: ' . $fechaActiva,
            'paciente' => 'Paciente: ' . ($filtros['paciente'] ?? ''),
        ], $filtros);
    @endphp

    <x-list-search form-id="buscar-citas" route-name="citas.index" search-label="Buscar citas"
                   placeholder="Paciente o motivo" :filters="$filtros" :active-labels="$filtrosActivos"
                   :total="$citas->count()" singular="cita" plural="citas">
        <x-slot:hidden>
            @if (isset($filtros['paciente']))
                <input type="hidden" name="paciente" value="{{ $filtros['paciente'] }}">
            @endif
        </x-slot:hidden>

        <x-slot:shortcuts>
            <fieldset class="d-flex flex-wrap gap-2">
                <legend class="visually-hidden">Periodo de las citas</legend>
                @foreach (['' => 'Cualquier fecha'] + $periodos as $valor => $etiqueta)
                    <input type="radio" class="btn-check" name="periodo" value="{{ $valor }}"
                           id="citas-periodo-{{ $valor ?: 'todos' }}"
                           @checked(!isset($filtros['fecha']) && ($filtros['periodo'] ?? '') === $valor)>
                    <label class="btn btn-outline-secondary" for="citas-periodo-{{ $valor ?: 'todos' }}">{{ $etiqueta }}</label>
                @endforeach
            </fieldset>
        </x-slot:shortcuts>

        <div class="list-search__field">
            <label for="citas-estado" class="form-label small fw-semibold mb-1">Estado</label>
            <select id="citas-estado" name="estado" class="form-select">
                <option value="">Todos los estados</option>
                @foreach ($estados as $valor => $etiqueta)
                    <option value="{{ $valor }}" @selected(($filtros['estado'] ?? '') === $valor)>{{ $etiqueta }}</option>
                @endforeach
            </select>
        </div>

        <div class="list-search__field">
            <label for="citas-fecha" class="form-label small fw-semibold mb-1">Fecha exacta</label>
            <input id="citas-fecha" type="date" name="fecha" class="form-control" value="{{ $filtros['fecha'] ?? '' }}">
        </div>
    </x-list-search>

    @fragment('resultados-busqueda')
    <div id="buscar-citas-resultados" class="record-list">
        <table class="table table-hover align-middle mb-0 record-table" role="table" aria-label="Citas">
            <thead role="rowgroup">
                <tr role="row">
                    <th scope="col" role="columnheader">Paciente y motivo</th>
                    <th scope="col" role="columnheader">Fecha y hora</th>
                    <th scope="col" role="columnheader">Estado</th>
                    <th scope="col" role="columnheader" class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody role="rowgroup">
                @forelse ($citas as $cita)
                    <tr role="row">
                        <td class="record-table__title" role="cell">
                            <div class="record-identity">
                                <x-record-avatar :name="$cita->paciente->nombre" />
                                <div>
                                    <a href="{{ route('citas.show', ['cita' => $cita, 'agenda_origen' => 'lista', 'agenda_filtros' => $filtros]) }}" class="record-identity__name">
                                        {{ $cita->paciente->nombre }}
                                    </a>
                                    <p class="record-identity__caption">{{ $cita->motivo }}</p>
                                </div>
                            </div>
                        </td>
                        <td role="cell">
                            <span class="record-table__label" aria-hidden="true">Fecha y hora</span>
                            <time datetime="{{ $cita->fecha_hora->toIso8601String() }}" class="record-date">
                                <strong>{{ $cita->fecha_hora->format('H:i') }}</strong>
                                <span>{{ $cita->fecha_hora->format('d/m/Y') }}</span>
                            </time>
                        </td>
                        <td role="cell">
                            <span class="record-table__label" aria-hidden="true">Estado</span>
                            <x-appointment-status :status="$cita->estado" />
                        </td>
                        <td class="record-table__actions" role="cell">
                            <x-record-actions :label="'Más acciones de la cita de ' . $cita->paciente->nombre">
                                <x-slot:primary>
                                    @if ($cita->estado === 'programada')
                                        <a href="{{ \App\Support\ConsultaAgenda::odontograma($cita, ['agenda_origen' => 'lista', 'agenda_filtros' => $filtros]) }}" class="btn btn-sm btn-outline-success">
                                            <i class="bi bi-folder2-open" aria-hidden="true"></i> Atender consulta
                                        </a>
                                    @elseif ($cita->estado === 'atendida')
                                        <a href="{{ \App\Support\ConsultaAgenda::odontograma($cita, ['agenda_origen' => 'lista', 'agenda_filtros' => $filtros]) }}#{{ $cita->evolucion_exists ? 'consulta-nota-registrada' : 'consulta-nota' }}"
                                           class="btn btn-sm {{ $cita->evolucion_exists ? 'btn-outline-primary' : 'btn-primary' }}">
                                            <i class="bi bi-file-medical" aria-hidden="true"></i>
                                            {{ $cita->evolucion_exists ? 'Ver nota clínica' : 'Registrar nota' }}
                                        </a>
                                    @else
                                        <a href="{{ route('citas.show', ['cita' => $cita, 'agenda_origen' => 'lista', 'agenda_filtros' => $filtros]) }}" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye" aria-hidden="true"></i> Ver cita
                                        </a>
                                    @endif
                                </x-slot:primary>
                                @unless ($cita->estado === 'cancelada')
                                    <li>
                                        <a href="{{ route('citas.show', ['cita' => $cita, 'agenda_origen' => 'lista', 'agenda_filtros' => $filtros]) }}" class="dropdown-item">
                                            <i class="bi bi-eye" aria-hidden="true"></i> Ver cita
                                        </a>
                                    </li>
                                @endunless
                                @if ($cita->estado === 'programada')
                                    <li>
                                        <a href="{{ route('citas.edit', $cita) }}" class="dropdown-item">
                                            <i class="bi bi-pencil" aria-hidden="true"></i> Editar cita
                                        </a>
                                    </li>
                                @endif
                                <li>
                                    <a href="{{ \App\Support\ConsultaAgenda::odontograma($cita, ['agenda_origen' => 'lista', 'agenda_filtros' => $filtros]) }}" class="dropdown-item">
                                        <i class="fa-solid fa-teeth-open" aria-hidden="true"></i> Odontograma
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                @if ($cita->estado === 'programada')
                                    <li>
                                        <form action="{{ route('citas.cancelar', $cita) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="dropdown-item text-danger"
                                                    onclick="return confirm('¿Cancelar cita?')">
                                                <i class="bi bi-x-circle" aria-hidden="true"></i> Cancelar cita
                                            </button>
                                        </form>
                                    </li>
                                @endif
                                <li>
                                    <form action="{{ route('citas.destroy', $cita) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="dropdown-item text-danger"
                                                onclick="return confirm('¿Eliminar cita?')">
                                            <i class="bi bi-trash" aria-hidden="true"></i> Eliminar cita
                                        </button>
                                    </form>
                                </li>
                            </x-record-actions>
                        </td>
                    </tr>
                @empty
                    <tr role="row">
                        <td colspan="4" class="record-table__empty" role="cell">
                            {{ $filtros ? 'No hay citas que coincidan con los filtros.' : 'No hay citas registradas' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @endfragment

</div>
@endsection

@push('scripts')
<script>
    document.getElementById('buscar-citas').addEventListener('change', event => {
        if (event.target.name !== 'periodo') return;

        const form = event.currentTarget;
        form.elements.fecha.value = '';
        form.requestSubmit();
    });
</script>
@endpush
