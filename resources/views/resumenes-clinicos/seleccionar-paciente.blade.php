@extends('layouts.app')

@section('content')
    <div class="container record-detail py-4">
        <a href="{{ route('resumenes-clinicos.index') }}" class="record-back">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver a Resúmenes
        </a>
        <header class="record-hero">
            <div class="record-identity">
                <span class="record-avatar record-avatar--large" aria-hidden="true"><i class="bi bi-file-earmark-plus"></i></span>
                <div><h1>Nuevo resumen clínico</h1></div>
            </div>
        </header>

        <section class="record-panel" aria-labelledby="seleccionar-paciente">
            <h2 id="seleccionar-paciente"><i class="bi bi-person-search" aria-hidden="true"></i> Seleccionar paciente</h2>
            <div class="record-panel__body">
                <form action="{{ route('resumenes-clinicos.seleccionar') }}" method="GET" id="paciente-resumen"
                      role="search" aria-label="Buscar paciente" data-live-search>
                    <label for="buscar-paciente-resumen" class="form-label">Nombre del paciente</label>
                    <div class="d-flex flex-wrap gap-2">
                        <input type="search" id="buscar-paciente-resumen" name="q" class="form-control flex-grow-1 w-auto"
                               placeholder="Escribe un nombre" value="{{ $busqueda }}" maxlength="120"
                               autocomplete="off" aria-controls="paciente-resumen-resultados">
                        <button type="submit" class="btn btn-outline-primary">Buscar</button>
                    </div>
                </form>
                <p id="paciente-resumen-estado" class="small text-body-secondary mb-0" role="status"></p>

                @fragment('cantidad')
                <p id="paciente-resumen-resumen" class="small text-body-secondary mt-3 mb-2" aria-live="polite">
                    {{ $pacientes->total() }} {{ $pacientes->total() === 1 ? 'paciente' : 'pacientes' }}
                </p>
                @endfragment

                @fragment('pacientes')
                <div id="paciente-resumen-resultados">
                    @if ($pacientes->isEmpty())
                        <p class="text-body-secondary mb-0">No se encontraron pacientes.</p>
                    @else
                        <ul class="list-group">
                            @foreach ($pacientes as $paciente)
                                <li class="list-group-item p-0">
                                    <a href="{{ route('pacientes.resumenes.create', ['paciente' => $paciente, 'origen' => 'menu']) }}"
                                       class="list-group-item-action d-flex justify-content-between align-items-center gap-3 px-3 py-2 text-decoration-none">
                                        <span class="text-break">
                                            <span class="d-block fw-semibold">{{ $paciente->nombre }}</span>
                                            <small class="text-body-secondary">{{ $paciente->grupo?->nombre ?? 'Sin grupo' }} · Ficha {{ $paciente->id }}</small>
                                        </span>
                                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        @if ($pacientes->hasPages())
                            <div class="mt-3">{{ $pacientes->links() }}</div>
                        @endif
                    @endif
                </div>
                @endfragment
            </div>
        </section>
    </div>
@endsection
