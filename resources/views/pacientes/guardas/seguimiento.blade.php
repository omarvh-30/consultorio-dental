@php
    $etapa = $guarda->siguienteEtapa();
    $acciones = [];
    if (!$guarda->fecha_termino && $etapa) {
        $acciones[$etapa] = \App\Models\GuardaSeguimiento::ETAPAS[$etapa];
    }
    if (!$guarda->fecha_termino && $guarda->saldo()->isPositive()) {
        $acciones['abono'] = 'Abono al aparato';
    }
    if ($guarda->entregadoYLiquidado()) {
        $acciones['revision'] = 'Revisión';
    }
@endphp

<div id="seguimiento-guarda-{{ $guarda->id }}" class="modal fade" tabindex="-1"
     aria-labelledby="titulo-seguimiento-guarda-{{ $guarda->id }}" data-guarda-seguimiento
     @if ($seleccionado) data-seguimiento-seleccionado @endif>
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-warning bg-opacity-25">
                <h2 id="titulo-seguimiento-guarda-{{ $guarda->id }}" class="modal-title fs-5">
                    <i class="fa-solid fa-clock-rotate-left me-1" aria-hidden="true"></i>
                    Seguimiento · {{ $guarda->nombre_aparato }}
                </h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body p-3 p-lg-4 record-detail">
                @if ($seleccionado && $errors->any())
                    <ul class="alert alert-danger" role="alert">
                        @foreach ($errors->all() as $mensaje)
                            <li>{{ $mensaje }}</li>
                        @endforeach
                    </ul>
                @endif
                <div class="row g-4">
                    @if ($acciones)
                        <section class="col-md-5" aria-labelledby="nuevo-seguimiento-guarda-{{ $guarda->id }}">
                            <div class="card border-0 shadow-sm rounded-3">
                                <div class="card-body">
                                    <h3 class="h6 fw-semibold mb-3" id="nuevo-seguimiento-guarda-{{ $guarda->id }}">
                                        Nuevo seguimiento
                                    </h3>
                                    @include('pacientes.guardas.form-seguimiento')
                                </div>
                            </div>
                        </section>
                    @endif

                    <section class="{{ $acciones ? 'col-md-7' : 'col-12' }}" aria-labelledby="historial-guarda-{{ $guarda->id }}">
                        <h3 class="h6 fw-semibold mb-3" id="historial-guarda-{{ $guarda->id }}">Historial del aparato</h3>
                        <p class="small text-muted mb-2">
                            <strong>Cobrado en revisiones:</strong> ${{ number_format($guarda->cobradoEnRevisiones()->toFloat(), 2) }}
                        </p>
                        <ul class="record-history card" role="list">
                            @forelse ($guarda->seguimientos as $paso)
                                <li>
                                    <div class="record-history__heading">
                                        <div>
                                            <h4 class="h6 fw-semibold mb-1">{{ \App\Models\GuardaSeguimiento::TIPOS[$paso->tipo] }}</h4>
                                            <time class="record-identity__caption" datetime="{{ $paso->fecha->toDateString() }}">
                                                {{ $paso->fecha->format('d/m/Y') }}
                                            </time>
                                        </div>
                                        <span class="record-pill {{ $paso->tipo === 'revision' ? 'record-pill--warning' : 'record-pill--primary' }}">
                                            {{ $paso->tipo === 'revision' ? 'Cobro de revisión' : 'Abono al aparato' }} · ${{ number_format((float) $paso->importe, 2) }}
                                        </span>
                                    </div>
                                    @if ($paso->fecha_programada)
                                        <p class="record-identity__caption mt-2">Programada para el {{ $paso->fecha_programada->format('d/m/Y') }}</p>
                                    @endif
                                    @if ($paso->observaciones)
                                        <p class="record-notes my-2">{{ $paso->observaciones }}</p>
                                    @endif
                                    <details class="mt-2">
                                        <summary class="btn btn-sm btn-outline-secondary">Ver firma</summary>
                                        <img class="record-signature mt-2" src="{{ $paso->firma }}" loading="lazy" alt="Firma del paciente para este seguimiento">
                                    </details>
                                </li>
                            @empty
                                <li class="small text-muted">Aún no hay seguimientos registrados.</li>
                            @endforelse
                        </ul>
                    </section>
                </div>
            </div>
        </div>
    </div>
</div>

@once
    @push('scripts')
        @include('pacientes.guardas.scripts')
    @endpush
@endonce
