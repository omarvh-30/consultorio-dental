@php
    $historialProtesis = $paciente->protesis()
        ->with('seguimientos')
        ->orderByDesc('fecha_inicio')
        ->get();
    $protesisActiva = $historialProtesis->firstWhere('estado', 'en_proceso');
    $costoProtesis = $protesisActiva?->costo_total;
    $totalAplicado = (string) ($protesisActiva?->totalPagado() ?? '0.00');
    $saldoPendiente = $protesisActiva?->saldoPendiente();
    $puedeFinalizar = $saldoPendiente?->isZero() ?? false;
    $porcentaje = null;

    if ($puedeFinalizar) {
        $porcentaje = 100;
    } elseif ($costoProtesis !== null) {
        $porcentaje = $costoProtesis > 0 ? min(99, (int) round($totalAplicado * 100 / $costoProtesis)) : 0;
    }

    $etapasProtesis = \App\Models\ProtesisSeguimiento::ETAPAS;
@endphp


<div class="card border-0 shadow-sm mb-3">

    @if($historialProtesis->isNotEmpty())
        <div class="card-body">

            <div class="ortho-summary">

                {{-- ÍCONO --}}
                <div class="ortho-avatar bg-success bg-opacity-25 text-white">
                    <i class="fa-solid fa-teeth-open"></i>
                </div>

                {{-- INFO PRINCIPAL --}}
                <div class="ortho-main">
                    <div class="ortho-label">
                        Tratamiento de prótesis dental
                    </div>

                    <div class="ortho-value">
                        @if($protesisActiva)
                            Prótesis activa
                        @else
                            Sin prótesis activa
                        @endif
                    </div>
                    <small class="opacity-75">
                        Registro y seguimiento clínico de prótesis
                    </small>
                </div>

                {{-- ESTADO + ACCIONES --}}
                <div class="d-flex flex-column align-items-end gap-2">

                    {{-- ESTADO --}}
                    @if($protesisActiva)
                        <span class="badge bg-success">
                            Activa
                        </span>
                    @else
                        <span class="badge bg-secondary">
                            Inactiva
                        </span>
                    @endif

                    {{-- BOTÓN NUEVA PRÓTESIS --}}
                    @if(!$protesisActiva)
                        <button class="btn btn-primary btn-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#modalNuevaProtesis">
                            <i class="fa-solid fa-plus me-1"></i>
                            Nueva prótesis
                        </button>
                    @endif

                </div>

            </div>

        </div>
    @endif

    {{-- ================= BODY ================= --}}
    <div class="card-body">

        {{-- ===== PRÓTESIS ACTIVA ===== --}}
        @if($protesisActiva)
        <div class="card border-2 shadow-sm mb-4">
            <div class="card-body">
                <div class="treatment-card-layout d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="fw-semibold mb-2">
                            <i class="fa-solid fa-circle-play me-1 text-success"></i>
                            Prótesis dental en curso
                        </div>

                        <div class="small text-muted">
                            <div><strong>Inicio:</strong> {{ $protesisActiva->fecha_inicio->format('d/m/Y') }}</div>
                            <div><strong>Tipo:</strong> {{ ucfirst($protesisActiva->tipo) }}</div>
                            <div><strong>Zona:</strong> {{ $protesisActiva->zona ?? '—' }}</div>

                            @include('pacientes.partials.resumen-pagos', [
                                'costoTotal' => $costoProtesis,
                                'totalAplicado' => $totalAplicado,
                                'pendiente' => $saldoPendiente === null ? null : (string) $saldoPendiente,
                                'porcentaje' => $porcentaje,
                            ])
                        </div>

                        @if($protesisActiva->observaciones)
                            <div class="fst-italic text-muted small mt-3">
                                <strong>Observaciones:</strong> {{ $protesisActiva->observaciones }}
                            </div>
                        @endif

                        @if(!$puedeFinalizar)
                            <p id="requisitoFinalizarProtesis" class="small text-muted mt-3 mb-0">
                                {{ $saldoPendiente === null ? 'Define el costo total para finalizar.' : 'Liquida el saldo para finalizar.' }}
                            </p>
                        @endif
                    </div>

                    <div class="treatment-actions d-flex flex-column gap-2 text-end">
                        <button type="button" class="btn btn-outline-secondary btn-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#modalSeguimientoProtesis-{{ $protesisActiva->id }}">
                            <i class="fa-solid fa-clock-rotate-left me-1"></i>
                            Seguimiento
                        </button>

                        @include('pacientes.imagenes.acceso', ['claveImagen' => 'protesis', 'registroImagen' => $protesisActiva])
                        @include('pacientes.partials.menu-pdf-tratamiento', [
                            'etiquetaPdf' => 'Prótesis PDF',
                            'urlPdf' => route('protesis.timeline.pdf', $protesisActiva),
                        ])

                        <button type="button" class="btn btn-outline-success btn-sm"
                                data-bs-toggle="modal" data-bs-target="#modalFinalizarProtesis"
                                @disabled(!$puedeFinalizar)
                                @if(!$puedeFinalizar) aria-describedby="requisitoFinalizarProtesis" @endif>
                            <i class="fa-solid fa-check me-1"></i>
                            Finalizar
                        </button>
                    </div>
                </div>

                @if($costoProtesis === null)
                    <form method="POST" action="{{ route('protesis.costo', $protesisActiva) }}" class="mt-3">
                        @csrf
                        @method('PATCH')
                        <label for="costoProtesisActiva" class="form-label small fw-semibold">Definir costo total</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">$</span>
                            <input id="costoProtesisActiva" name="costo_total" type="number" inputmode="decimal"
                                   class="form-control" min="0" max="99999999.99" step="0.01"
                                   value="{{ $errors->protesisCosto->any() ? old('costo_total') : '' }}" required>
                            <button type="submit" class="btn btn-primary">Guardar costo</button>
                        </div>
                        @error('costo_total', 'protesisCosto')
                            <div class="text-danger small mt-1" role="alert">{{ $message }}</div>
                        @enderror
                    </form>
                @endif
            </div>
        </div>
        @endif

        {{-- ===== HISTORIAL DE PRÓTESIS ===== --}}
        @foreach($historialProtesis as $protesis)
            @if(!$protesisActiva || $protesis->id !== $protesisActiva->id)
            <div class="card mb-3 border
                {{ $protesis->estado === 'finalizada' ? 'border-success' : 'border-secondary' }}">

                <div class="card-body treatment-card-layout d-flex justify-content-between align-items-start">

                    <div>
                        <h6 class="mb-1">
                            Prótesis {{ ucfirst($protesis->tipo) }}
                            <span class="badge bg-{{ $protesis->estado === 'finalizada' ? 'success' : 'secondary' }} ms-2">
                                {{ ucfirst($protesis->estado) }}
                            </span>
                        </h6>

                        <div class="small text-muted">
                            <div><strong>Inicio:</strong> {{ $protesis->fecha_inicio->format('d/m/Y') }}</div>
                            <div><strong>Fin:</strong> {{ $protesis->fecha_termino?->format('d/m/Y') ?? '—' }}</div>
                            <div>
                                <strong>Costo total:</strong>
                                {{ $protesis->costo_total === null ? 'Sin definir' : '$'.number_format($protesis->costo_total, 2) }}
                            </div>
                        </div>
                    </div>

                    {{-- ===== ACCIONES ===== --}}
                    <div class="treatment-actions d-flex flex-column gap-2 text-end">
                        <button type="button" class="btn btn-outline-secondary btn-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#modalSeguimientoProtesis-{{ $protesis->id }}">
                            <i class="fa-solid fa-clock-rotate-left me-1"></i>
                            Seguimiento
                        </button>

                        @include('pacientes.imagenes.acceso', ['claveImagen' => 'protesis', 'registroImagen' => $protesis])
                        @include('pacientes.partials.menu-pdf-tratamiento', [
                            'etiquetaPdf' => 'Prótesis PDF',
                            'urlPdf' => route('protesis.timeline.pdf', $protesis),
                        ])

                    </div>

                </div>
            </div>
            @endif
        @endforeach

        {{-- EMPTY STATE --}}
        @if(!$protesisActiva && $historialProtesis->count() === 0)
        <div class="text-center p-4">
            <i class="fa-solid fa-teeth-open fa-2x text-muted mb-2"></i>

            <div class="fw-semibold mb-1">
                Sin registros de prótesis
            </div>

            <div class="small text-muted mb-3">
                Inicie un nuevo tratamiento de prótesis para este paciente
            </div>

            <button class="btn btn-primary btn-sm"
                    data-bs-toggle="modal"
                    data-bs-target="#modalNuevaProtesis">
                <i class="fa-solid fa-plus me-1"></i>
                Nueva prótesis
            </button>
        </div>
        @endif

    </div>
</div>


{{-- ================= MODAL NUEVA PRÓTESIS PREMIUM LIGERA ================= --}}
@if(!$protesisActiva)
<div class="modal fade" id="modalNuevaProtesis" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="{{ route('protesis.store', $paciente->id) }}"
              class="modal-content border-0 shadow-sm rounded-3 overflow-hidden">
            @csrf

            {{-- HEADER --}}
            <div class="modal-header bg-primary bg-opacity-10 text-dark border-bottom">
                <h5 class="modal-title fw-semibold d-flex align-items-center gap-2">
                    <i class="fa-solid fa-teeth-open"></i>
                    Nueva Prótesis
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            {{-- BODY --}}
            <div class="modal-body p-4 bg-white">
                @if($errors->protesisNueva->any())
                    <div class="alert alert-danger" role="alert">
                        @foreach($errors->protesisNueva->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif
                <div class="row g-3">

                    <div class="col-md-6">
                        <label for="tipoNuevaProtesis" class="form-label fw-semibold">Tipo *</label>
                        <select id="tipoNuevaProtesis" name="tipo" class="form-select border rounded shadow-sm" required>
                            <option value="">Seleccionar</option>
                            <option value="superior" @selected(old('tipo') === 'superior')>Superior</option>
                            <option value="inferior" @selected(old('tipo') === 'inferior')>Inferior</option>
                            <option value="completa" @selected(old('tipo') === 'completa')>Completa</option>
                            <option value="parcial" @selected(old('tipo') === 'parcial')>Parcial</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="zonaNuevaProtesis" class="form-label fw-semibold">Zona</label>
                        <select id="zonaNuevaProtesis" name="zona" class="form-select border rounded shadow-sm">
                            <option value="">Seleccionar</option>
                            <option value="maxilar" @selected(old('zona') === 'maxilar')>Maxilar</option>
                            <option value="mandibula" @selected(old('zona') === 'mandibula')>Mandíbula</option>
                            <option value="bimaxilar" @selected(old('zona') === 'bimaxilar')>Bimaxilar</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="fechaNuevaProtesis" class="form-label fw-semibold">Fecha inicio *</label>
                        <input id="fechaNuevaProtesis" type="date" name="fecha_inicio" value="{{ old('fecha_inicio') }}"
                               class="form-control border rounded shadow-sm" required>
                    </div>

                    <div class="col-md-6">
                        <label for="costoNuevaProtesis" class="form-label fw-semibold">Costo total del tratamiento *</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input id="costoNuevaProtesis" name="costo_total" type="number" inputmode="decimal"
                                   class="form-control" min="0" max="99999999.99" step="0.01"
                                   value="{{ old('costo_total') }}" required>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Observaciones</label>
                        <textarea name="observaciones" class="form-control border rounded shadow-sm" rows="3" placeholder="Agregue notas o comentarios...">{{ old('observaciones') }}</textarea>
                    </div>

                </div>
            </div>

            {{-- FOOTER --}}
            <div class="modal-footer border-0 bg-white pt-3 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-outline-secondary shadow-sm" data-bs-dismiss="modal">
                    Cancelar
                </button>

                <button type="submit" class="btn btn-primary shadow-sm d-flex align-items-center gap-2">
                    <i class="fa-solid fa-check"></i>
                    Registrar
                </button>
            </div>

        </form>
    </div>
</div>
@endif


{{-- ================= MODAL FINALIZAR PRÓTESIS PREMIUM ================= --}}
@if($puedeFinalizar)
<div class="modal fade" id="modalFinalizarProtesis" tabindex="-1">
    <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable">
        <form method="POST"
              action="{{ route('protesis.finalizar', $protesisActiva->id) }}"
              class="modal-content border-0 shadow-sm rounded-3 overflow-hidden">
            @csrf

            {{-- HEADER --}}
            <div class="modal-header bg-success bg-opacity-10 text-dark border-bottom">
                <h5 class="modal-title fw-semibold d-flex align-items-center gap-2">
                    <i class="fa-solid fa-check"></i>
                    Finalizar Prótesis
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            {{-- BODY --}}
            <div class="modal-body p-4 bg-white">
                @if($errors->protesisFinalizacion->any())
                    <div class="alert alert-danger" role="alert">
                        @foreach($errors->protesisFinalizacion->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif
                <div class="mb-3">
                    <label for="fechaFinalizarProtesis" class="form-label fw-semibold">Fecha finalización *</label>
                    <input id="fechaFinalizarProtesis" type="date" name="fecha_termino" value="{{ old('fecha_termino') }}"
                           min="{{ $protesisActiva->fecha_inicio->toDateString() }}" class="form-control border rounded shadow-sm" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Observaciones</label>
                    <textarea name="observaciones" class="form-control border rounded shadow-sm" rows="3" placeholder="Agregue notas o comentarios...">{{ old('observaciones') }}</textarea>
                </div>
            </div>

            {{-- FOOTER --}}
            <div class="modal-footer border-0 bg-white pt-3 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-outline-secondary shadow-sm" data-bs-dismiss="modal">
                    Cancelar
                </button>

                <button type="submit" class="btn btn-success shadow-sm d-flex align-items-center gap-2">
                    <i class="fa-solid fa-check"></i>
                    Finalizar
                </button>
            </div>

        </form>
    </div>
</div>
@endif



{{-- ================= MODAL SEGUIMIENTO PRÓTESIS PREMIUM LINEAL ================= --}}
@foreach($historialProtesis as $protesis)
@php
    $esProtesisActiva = $protesisActiva?->is($protesis);
@endphp
<div class="modal fade" id="modalSeguimientoProtesis-{{ $protesis->id }}" tabindex="-1"
     aria-labelledby="tituloSeguimientoProtesis-{{ $protesis->id }}">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

            {{-- HEADER --}}
            <div class="modal-header bg-warning bg-opacity-25 text-dark border-bottom">
                <h5 class="modal-title fw-semibold d-flex align-items-center gap-2"
                    id="tituloSeguimientoProtesis-{{ $protesis->id }}">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    Seguimiento clínico de prótesis
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            {{-- BODY --}}
            <div class="modal-body p-4 bg-white">
                <div class="row g-4">

                    @if($esProtesisActiva)
                    {{-- FORMULARIO NUEVO PASO --}}
                    <div class="col-md-5">
                        <div class="card border-0 shadow-sm h-100 rounded-3">
                            <div class="card-body">

                                <h6 class="fw-semibold mb-3 text-secondary d-flex align-items-center gap-2">
                                    <i class="fa-solid fa-plus"></i>
                                    Nuevo paso clínico
                                </h6>

                                <form method="POST" action="{{ route('protesis.seguimiento.store', $protesis) }}"
                                      id="formSeguimientoProtesis">
                                    @csrf

                                    @if($errors->protesisSeguimiento->any())
                                        <div class="alert alert-danger" role="alert">
                                            @foreach($errors->protesisSeguimiento->all() as $error)
                                                <div>{{ $error }}</div>
                                            @endforeach
                                        </div>
                                    @endif

                                    <div class="mb-3">
                                        <label for="etapaSeguimientoProtesis" class="form-label fw-semibold">Etapa clínica *</label>
                                        <select id="etapaSeguimientoProtesis" name="tipo_evento"
                                                class="form-select border rounded shadow-sm" required>
                                            <option value="">Seleccionar</option>
                                            @foreach($etapasProtesis as $valor => $etapa)
                                                <option value="{{ $valor }}" @selected(old('tipo_evento') === $valor)>{{ $etapa }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label for="fechaSeguimientoProtesis" class="form-label fw-semibold">Fecha *</label>
                                        <input id="fechaSeguimientoProtesis" type="date" name="fecha" value="{{ old('fecha') }}"
                                               class="form-control border rounded shadow-sm" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="descripcionSeguimientoProtesis" class="form-label fw-semibold">Observaciones</label>
                                        <textarea id="descripcionSeguimientoProtesis" name="descripcion" class="form-control border rounded shadow-sm"
                                                  rows="3">{{ old('descripcion') }}</textarea>
                                    </div>

                                    <div class="mb-3">
                                        <label for="pagoSeguimientoProtesis" class="form-label fw-semibold">Pago de la sesión</label>
                                        <div class="input-group">
                                            <span class="input-group-text">$</span>
                                            <input id="pagoSeguimientoProtesis" name="pago" type="number" inputmode="decimal"
                                                   class="form-control" min="0" max="{{ (string) $saldoPendiente ?: '0.00' }}" step="0.01"
                                                   value="{{ old('pago') }}" placeholder="0.00">
                                        </div>
                                        @if($saldoPendiente === null)
                                            <div class="form-text">Define el costo del tratamiento para registrar pagos.</div>
                                        @endif
                                    </div>

                                    <div class="text-end">
                                        <button type="submit" class="btn btn-primary shadow-sm">
                                            Continuar
                                            <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i>
                                        </button>
                                    </div>

                                </form>

                            </div>
                        </div>
                    </div>
                    @endif

                    {{-- TIMELINE PREMIUM --}}
                    <div class="{{ $esProtesisActiva ? 'col-md-7' : 'col-12' }} position-relative">
                        @if($protesis->seguimientos->isNotEmpty())
                            <p class="text-end mb-3">
                                <strong>Total de pagos registrados</strong>
                                ${{ number_format((string) $protesis->totalPagado(), 2) }}
                            </p>
                        @endif

                        <ul class="timeline-premium list-unstyled m-0 p-0 position-relative">
                            @forelse($protesis->seguimientos as $seguimiento)
                                @php
                                    $colorMap = [
                                        'preparacion' => 'warning',
                                        'impresion' => 'primary',
                                        'provisional' => 'info',
                                        'prueba' => 'success',
                                        'ajuste' => 'danger',
                                        'cementacion' => 'dark',
                                    ];
                                    $color = $colorMap[$seguimiento->tipo_evento] ?? 'secondary';
                                    $etapa = $etapasProtesis[$seguimiento->tipo_evento] ?? ucfirst($seguimiento->tipo_evento);
                                @endphp
                                <li class="mb-3 position-relative d-flex justify-content-start gap-3">
                                    {{-- Círculo en la línea --}}
                                    <span class="timeline-dot position-absolute top-0 start-50 translate-middle bg-{{ $color }} rounded-circle border border-white"></span>

                                    <div class="timeline-card bg-light border rounded shadow-sm p-2 ms-5 w-100">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="fw-semibold text-{{ $color }}">{{ $etapa }}</span>
                                            <small class="text-muted">{{ $seguimiento->fecha->format('d/m/Y') }}</small>
                                        </div>
                                        @if($seguimiento->descripcion)
                                            <div class="text-muted fst-italic small mt-1">
                                                Observaciones: {{ $seguimiento->descripcion }}
                                            </div>
                                        @endif
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-2">
                                            <div class="small">
                                                @if($seguimiento->pago > 0)
                                                    <strong>${{ number_format($seguimiento->pago, 2) }}</strong>
                                                @else
                                                    <span class="text-muted">Sin pago registrado</span>
                                                @endif
                                                @if($seguimiento->firma || $seguimiento->pago > 0)
                                                    <span class="badge {{ $seguimiento->firma ? 'bg-success' : 'bg-warning text-dark' }}">
                                                        {{ $seguimiento->firma ? 'Firmado' : 'Pendiente de firma' }}
                                                    </span>
                                                @endif
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-secondary"
                                                    data-bs-toggle="modal" data-bs-target="#modalInformacionProtesis"
                                                    data-seguimiento-id="{{ $seguimiento->id }}"
                                                    data-seguimientos-modal="#modalSeguimientoProtesis-{{ $protesis->id }}"
                                                    data-etapa="{{ $etapa }}"
                                                    data-fecha="{{ $seguimiento->fecha->format('d/m/Y') }}"
                                                    data-descripcion="{{ $seguimiento->descripcion }}"
                                                    data-pago="{{ $seguimiento->pago > 0 ? '$'.number_format($seguimiento->pago, 2) : 'Sin pago registrado' }}"
                                                    data-firma="{{ $seguimiento->firma }}"
                                                    @if($seguimiento->pago > 0 && !$seguimiento->firma)
                                                        data-url-firma="{{ route('protesis.seguimiento.firma', $seguimiento) }}"
                                                    @endif>
                                                Información
                                            </button>
                                        </div>
                                    </div>
                                </li>
                            @empty
                                <li class="text-muted fst-italic">No hay seguimientos registrados</li>
                            @endforelse
                        </ul>

                    </div>

                </div>
            </div>

            {{-- FOOTER --}}
            <div class="modal-footer border-0 bg-white pt-3 d-flex justify-content-end">
                <button type="button" class="btn btn-outline-secondary shadow-sm" data-bs-dismiss="modal">
                    Cerrar
                </button>
            </div>

        </div>
    </div>
</div>
@endforeach

@if($historialProtesis->isNotEmpty())
    @include('pacientes.protesis.informacion-seguimiento')

    @if($protesisActiva)
        @include('pacientes.protesis.confirmar-seguimiento')
    @endif

{{-- ESTILOS PREMIUM TIMELINE --}}
<style>
    .timeline-premium li {
        min-height: 60px;
    }
    .timeline-line {
        z-index: 0;
    }
    .timeline-dot {
        width: 16px;
        height: 16px;
        z-index: 1;
        top: 8px;
    }
    .timeline-card {
        position: relative;
        z-index: 2;
    }
    .timeline-card:hover {
        background-color: #f1f3f5;
        transition: 0.3s;
    }
</style>
@endif

@php
    $modalProtesisConError = match (true) {
        $errors->protesisNueva->any() => 'modalNuevaProtesis',
        $errors->protesisSeguimiento->any() && $protesisActiva !== null => 'modalSeguimientoProtesis-'.$protesisActiva->id,
        $errors->protesisFinalizacion->any() => 'modalFinalizarProtesis',
        default => null,
    };
@endphp

@if($modalProtesisConError || $errors->protesisCosto->any() || session('mostrar_protesis'))
    @push('scripts')
    <script type="module">
        bootstrap.Tab.getOrCreateInstance(document.querySelector('[data-bs-target="#protesis"]')).show();

        if (document.getElementById(@js($modalProtesisConError))) {
            bootstrap.Modal.getOrCreateInstance(document.getElementById(@js($modalProtesisConError))).show();
        }
    </script>
    @endpush
@endif
