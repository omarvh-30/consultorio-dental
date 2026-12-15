@extends('layouts.app')

@section('content')
<div class="container py-4">

    {{-- ===== HEADER ===== --}}
    <div class="page-heading d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 header-title mb-0">
                <i class="fa-solid fa-tooth me-2 text-primary"></i>
                Pacientes
            </h1>
            <div class="subtitle">Gestión clínica dental</div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('pacientes.grupos.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-people" aria-hidden="true"></i> Grupos
            </a>
            <a href="{{ route('pacientes.create') }}" class="btn btn-primary shadow-sm">
                <i class="bi bi-person-plus" aria-hidden="true"></i> Nuevo paciente
            </a>
        </div>
    </div>

    {{-- ===== ALERTA ===== --}}
    @if(session('success'))
        <div class="alert alert-success shadow-soft border-0">
            <i class="bi bi-check-circle me-1"></i>
            {{ session('success') }}
        </div>
    @endif

    @php
        $grupoActivo = $filtros['grupo'] ?? '';
        $filtrosActivos = array_intersect_key([
            'q' => 'Búsqueda: ' . ($filtros['q'] ?? ''),
            'tipo' => 'Tipo: ' . ($tipos[$filtros['tipo'] ?? ''] ?? ''),
            'grupo' => $grupoActivo === 'sin-grupo' ? 'Sin grupo' : 'Grupo: ' . $grupos->firstWhere('id', $grupoActivo)?->nombre,
            'nombre' => 'Nombre: ' . ($filtros['nombre'] ?? ''),
            'telefono' => 'Teléfono: ' . ($filtros['telefono'] ?? ''),
            'email' => 'Correo: ' . ($filtros['email'] ?? ''),
        ], $filtros);
    @endphp

    <x-list-search form-id="buscar-pacientes" route-name="pacientes.index" search-label="Buscar pacientes"
                   placeholder="Nombre, teléfono o correo" :filters="$filtros" :active-labels="$filtrosActivos"
                   :total="$pacientes->count()" singular="paciente" plural="pacientes">
        <x-slot:hidden>
            @foreach (['nombre', 'telefono', 'email'] as $campo)
                @if (isset($filtros[$campo]))
                    <input type="hidden" name="{{ $campo }}" value="{{ $filtros[$campo] }}">
                @endif
            @endforeach
        </x-slot:hidden>

        <div class="list-search__field">
            <label for="pacientes-tipo" class="form-label small fw-semibold mb-1">Tipo de paciente</label>
            <select id="pacientes-tipo" name="tipo" class="form-select">
                <option value="">Todos los tipos</option>
                @foreach ($tipos as $valor => $etiqueta)
                    <option value="{{ $valor }}" @selected(($filtros['tipo'] ?? '') === $valor)>{{ $etiqueta }}</option>
                @endforeach
            </select>
        </div>

        <div class="list-search__field">
            <label for="pacientes-grupo" class="form-label small fw-semibold mb-1">Grupo</label>
            <select id="pacientes-grupo" name="grupo" class="form-select">
                <option value="">Todos los grupos</option>
                <option value="sin-grupo" @selected($grupoActivo === 'sin-grupo')>Sin grupo</option>
                @foreach ($grupos as $grupo)
                    <option value="{{ $grupo->id }}" @selected((string) $grupoActivo === (string) $grupo->id)>{{ $grupo->nombre }}</option>
                @endforeach
            </select>
        </div>
    </x-list-search>

    @fragment('resultados-busqueda')
    <div id="buscar-pacientes-resultados" class="record-list">
        <table class="table table-hover align-middle mb-0 record-table" role="table" aria-label="Pacientes">
            <thead role="rowgroup">
                <tr role="row">
                    <th scope="col" role="columnheader">Paciente</th>
                    <th scope="col" role="columnheader">Contacto</th>
                    <th scope="col" role="columnheader">Tipo de paciente</th>
                    <th scope="col" role="columnheader" class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody role="rowgroup">
                @forelse ($pacientes as $paciente)
                    <tr role="row">
                        <td class="record-table__title align-top" role="cell">
                            <div class="paciente-identidad-listado">
                                <div class="record-identity">
                                    <x-record-avatar :name="$paciente->nombre" />
                                    <a href="{{ route('pacientes.show', $paciente) }}" class="record-identity__name text-break">
                                        {{ $paciente->nombre }}
                                    </a>
                                </div>
                                <x-patient-group-badge :group="$paciente->grupo" />
                            </div>
                        </td>
                        <td class="record-table__contact" role="cell">
                            <span class="record-table__label" aria-hidden="true">Contacto</span>
                            <div class="record-contact">
                                @if ($paciente->telefono)
                                    <a href="tel:{{ $paciente->telefono }}">
                                        <i class="bi bi-telephone" aria-hidden="true"></i> {{ $paciente->telefono }}
                                    </a>
                                @endif
                                @if ($paciente->email)
                                    <a href="mailto:{{ $paciente->email }}">
                                        <i class="bi bi-envelope" aria-hidden="true"></i> {{ $paciente->email }}
                                    </a>
                                @endif
                                @if (!$paciente->telefono && !$paciente->email)
                                    <span class="text-muted">Sin datos de contacto</span>
                                @endif
                            </div>
                        </td>
                        <td class="record-table__types" role="cell">
                            <x-patient-type-badges :patient="$paciente" />
                        </td>
                        <td class="record-table__actions" role="cell">
                            <x-record-actions :label="'Más acciones de ' . $paciente->nombre">
                                <x-slot:primary>
                                    <a href="{{ route('pacientes.odontograma', $paciente) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="fa-solid fa-teeth-open" aria-hidden="true"></i> Odontograma
                                    </a>
                                </x-slot:primary>
                                <li>
                                    <a href="{{ route('pacientes.show', $paciente) }}" class="dropdown-item">
                                        <i class="bi bi-person-vcard" aria-hidden="true"></i> Ver ficha
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('pacientes.edit', $paciente) }}" class="dropdown-item">
                                        <i class="bi bi-pencil" aria-hidden="true"></i> Editar paciente
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('pacientes.historial', $paciente) }}" class="dropdown-item">
                                        <i class="bi bi-file-medical" aria-hidden="true"></i> Historial clínico
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form action="{{ route('pacientes.destroy', $paciente) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="dropdown-item text-danger"
                                                onclick="return confirm('¿Eliminar paciente?')">
                                            <i class="bi bi-trash" aria-hidden="true"></i> Eliminar paciente
                                        </button>
                                    </form>
                                </li>
                            </x-record-actions>
                        </td>
                    </tr>
                @empty
                    <tr role="row">
                        <td colspan="4" class="record-table__empty" role="cell">
                            {{ $filtros ? 'No hay pacientes que coincidan con los filtros.' : 'No hay pacientes registrados' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @endfragment

</div>
@endsection
