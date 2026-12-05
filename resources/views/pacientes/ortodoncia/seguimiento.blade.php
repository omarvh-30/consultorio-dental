@php
    $modalId = 'seguimiento-ortodoncia-'.$tratamiento->id;
    $recuperarSeguimiento = $modalOrtodoncia === $modalId;
    $cierreArcos = $tratamiento->fechaCierreArcos();
    $arcosActivos = $tratamiento->seguimientoActivo();
    $panelActivo = match ($recuperarSeguimiento ? old('formulario') : null) {
        'cita' => 'citas',
        'abono' => 'abonos',
        default => 'etapas',
    };
    $paneles = ['etapas' => 'Etapas', 'citas' => 'Citas y arcos', 'abonos' => 'Abonos'];
    $saldo = $tratamiento->saldoInicial();
    $etapas = [
        ['fecha_profilaxis', 'Profilaxis previa', $tratamiento->diagnostico],
        ['fecha_colocacion', 'Colocación de brackets', $tratamiento->fecha_profilaxis],
        ['fecha_retiro', 'Retiro de brackets', $cierreArcos],
        ['fecha_retenedores', 'Colocación de retenedores', $tratamiento->fecha_retiro],
    ];
@endphp

<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-labelledby="titulo-{{ $modalId }}">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="titulo-{{ $modalId }}">Seguimiento · Ortodoncia #{{ $tratamiento->id }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="px-3 pt-2 border-bottom">
                <ul class="nav nav-tabs border-0 flex-nowrap" role="tablist" aria-label="Secciones del seguimiento">
                    @foreach ($paneles as $panel => $etiqueta)
                        <li class="nav-item" role="presentation">
                            <button type="button" class="nav-link {{ $panelActivo === $panel ? 'active' : '' }}"
                                    id="tab-{{ $panel }}-{{ $modalId }}" data-bs-toggle="tab"
                                    data-bs-target="#{{ $panel }}-{{ $modalId }}" role="tab"
                                    aria-controls="{{ $panel }}-{{ $modalId }}"
                                    aria-selected="{{ $panelActivo === $panel ? 'true' : 'false' }}">
                                {{ $etiqueta }}
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="modal-body">
                @if ($recuperarSeguimiento)
                    @include('pacientes.ortodoncia.errores')
                @endif
                <div class="tab-content">
                    <section class="tab-pane {{ $panelActivo === 'etapas' ? 'active' : '' }}" id="etapas-{{ $modalId }}"
                             role="tabpanel" aria-labelledby="tab-etapas-{{ $modalId }}">
                        <h3 class="h6 fw-semibold">Etapas del tratamiento</h3>
                        <ol class="list-group list-group-numbered">
                            <li class="list-group-item d-flex align-items-baseline gap-2">
                                <div class="flex-grow-1">
                                    <strong>Diagnóstico inicial</strong>
                                    @if ($tratamiento->diagnostico)
                                        <p class="small text-muted mb-0 text-break">{{ $tratamiento->diagnostico }}</p>
                                    @elseif ($tratamiento->estaAbierta())
                                        <form method="POST" action="{{ route('ortodoncia.marcarPaso') }}" class="mt-2">
                                            @csrf
                                            <input type="hidden" name="ortodoncia_id" value="{{ $tratamiento->id }}">
                                            <input type="hidden" name="campo" value="diagnostico">
                                            <label class="visually-hidden" for="diagnostico-{{ $modalId }}">Diagnóstico inicial</label>
                                            <textarea name="diagnostico" class="form-control form-control-sm mb-2"
                                                      id="diagnostico-{{ $modalId }}" rows="2" maxlength="10000" required>{{ $recuperarSeguimiento ? old('diagnostico') : '' }}</textarea>
                                            <button class="btn btn-outline-primary btn-sm">Registrar diagnóstico</button>
                                        </form>
                                    @else
                                        <div class="small text-muted">Sin registro</div>
                                    @endif
                                </div>
                            </li>
                            @foreach ($etapas as [$campo, $nombre, $requisito])
                                @if ($campo === 'fecha_retiro')
                                    <li id="arcos-{{ $modalId }}" class="list-group-item d-flex align-items-baseline gap-2 {{ $arcosActivos ? 'border-primary' : '' }}">
                                        <div class="flex-grow-1">
                                            <strong>Revisiones y cambios de arcos</strong>
                                            <div class="small text-muted">
                                                @if ($cierreArcos)
                                                    Finalizado el {{ $cierreArcos->format('d/m/Y') }} ·
                                                @endif
                                                {{ $tratamiento->citas->count() }} {{ $tratamiento->citas->count() === 1 ? 'cita registrada' : 'citas registradas' }}
                                            </div>
                                            @if ($arcosActivos || $tratamiento->citas->isNotEmpty())
                                                <div class="mt-2">
                                                    <button type="button" class="btn {{ $arcosActivos ? 'btn-primary' : 'btn-outline-secondary' }} btn-sm"
                                                            data-abrir-citas="tab-citas-{{ $modalId }}">
                                                        {{ $arcosActivos ? 'Registrar cita de arcos' : 'Ver citas de arcos' }}
                                                    </button>
                                                </div>
                                            @endif
                                            @if ($arcosActivos && $tratamiento->citas->isNotEmpty())
                                                <details class="mt-2">
                                                    <summary class="link-primary small">Finalizar etapa de arcos</summary>
                                                    <form method="POST" action="{{ route('ortodoncia.marcarPaso') }}" class="mt-2 border rounded p-3">
                                                        @csrf
                                                        <input type="hidden" name="ortodoncia_id" value="{{ $tratamiento->id }}">
                                                        <input type="hidden" name="campo" value="fecha_cierre_arcos">
                                                        <p class="small mb-2">Al cerrar esta etapa, se habilitará el retiro de brackets y el historial quedará disponible para consulta.</p>
                                                        <button class="btn btn-outline-success btn-sm">Confirmar cierre de arcos</button>
                                                    </form>
                                                </details>
                                            @endif
                                        </div>
                                    </li>
                                @endif
                                <li class="list-group-item d-flex align-items-baseline gap-2"
                                    @if ($campo === 'fecha_retiro') id="retiro-{{ $modalId }}" @endif>
                                    <div class="flex-grow-1">
                                        <strong>{{ $nombre }}</strong>
                                        @if ($tratamiento->{$campo})
                                            <div class="small text-muted">{{ $tratamiento->{$campo}->format('d/m/Y') }}</div>
                                        @elseif ($tratamiento->estaAbierta() && $requisito)
                                            <form method="POST" action="{{ route('ortodoncia.marcarPaso') }}" class="mt-2">
                                                @csrf
                                                <input type="hidden" name="ortodoncia_id" value="{{ $tratamiento->id }}">
                                                <input type="hidden" name="campo" value="{{ $campo }}">
                                                <button class="btn btn-outline-primary btn-sm">Registrar {{ mb_strtolower($nombre) }}</button>
                                            </form>
                                        @else
                                            <div class="small text-muted">
                                                @if ($campo === 'fecha_retiro' && $arcosActivos)
                                                    Se habilita al finalizar la etapa de arcos.
                                                @else
                                                    {{ $tratamiento->estaAbierta() ? 'Pendiente' : 'Sin registro' }}
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                            <li class="list-group-item d-flex align-items-baseline gap-2">
                                <div>
                                    <strong>Fin del tratamiento</strong>
                                    <div class="small text-muted">
                                        {{ $tratamiento->fecha_fin?->format('d/m/Y') ?? ($tratamiento->estaAbierta() ? 'Pendiente' : 'Sin registro') }}
                                    </div>
                                </div>
                            </li>
                        </ol>
                    </section>

                    <section class="tab-pane {{ $panelActivo === 'abonos' ? 'active' : '' }}" id="abonos-{{ $modalId }}"
                             role="tabpanel" aria-labelledby="tab-abonos-{{ $modalId }}">
                        <h3 class="h6 fw-semibold">Pago inicial de brackets</h3>
                        @if ($tratamiento->estaAbierta() && ($saldo === null || $saldo->isPositive()))
                            @php($recuperarAbono = $recuperarSeguimiento && old('formulario') === 'abono')
                            <form method="POST" action="{{ route('ortodoncia.abonar', $tratamiento) }}" class="border rounded p-3 mb-3">
                                @csrf
                                <input type="hidden" name="formulario" value="abono">
                                <input type="hidden" name="operacion" value="{{ $recuperarAbono ? old('operacion', str()->uuid()) : str()->uuid() }}">
                                @if ($saldo === null)
                                    <label class="form-label" for="costo-{{ $modalId }}">Costo inicial de brackets</label>
                                    <input id="costo-{{ $modalId }}" name="costo_inicial" type="number" min="0" max="99999999.99" step="0.01"
                                           class="form-control form-control-sm mb-2" value="{{ $recuperarAbono ? old('costo_inicial') : '' }}" required>
                                @endif
                                <label class="form-label" for="abono-{{ $modalId }}">Abono {{ $saldo === null ? '(opcional)' : '' }}</label>
                                <input id="abono-{{ $modalId }}" name="importe" type="number" min="{{ $saldo === null ? '0' : '0.01' }}"
                                       max="{{ $saldo ?? '99999999.99' }}" step="0.01" class="form-control form-control-sm mb-2"
                                       value="{{ $recuperarAbono ? old('importe') : '' }}" @required($saldo !== null)>
                                <button class="btn btn-outline-primary btn-sm">{{ $saldo === null ? 'Guardar pago inicial' : 'Registrar abono' }}</button>
                            </form>
                        @endif
                        <ul class="list-group">
                            @forelse ($tratamiento->abonos as $abono)
                                <li class="list-group-item d-flex justify-content-between gap-2 small">
                                    <span>{{ $abono->created_at->format('d/m/Y') }}</span>
                                    <strong>${{ number_format($abono->importe, 2) }}</strong>
                                </li>
                            @empty
                                <li class="list-group-item small text-muted">Sin abonos registrados</li>
                            @endforelse
                        </ul>
                    </section>

                    <section class="tab-pane {{ $panelActivo === 'citas' ? 'active' : '' }}" id="citas-{{ $modalId }}"
                             role="tabpanel" aria-labelledby="tab-citas-{{ $modalId }}">
                        @if ($arcosActivos)
                            @include('pacientes.ortodoncia.form-cita')
                        @endif
                        <h3 class="h6 fw-semibold">Historial de revisiones y cambios de arcos</h3>
                        @forelse ($tratamiento->citas as $cita)
                            <article class="border rounded p-3 mb-2 small">
                                <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                                    <strong>{{ ($cita->fecha ?? $cita->created_at)->format('d/m/Y') }}</strong>
                                    <span>{{ $cita->pago === null ? 'Sin cobro registrado' : 'Cobro $'.number_format($cita->pago, 2) }}</span>
                                </div>
                                <div>Arco superior · {{ $cita->arco_superior ?? '—' }}</div>
                                <div>Arco inferior · {{ $cita->arco_inferior ?? '—' }}</div>
                                @if ($cita->firma)
                                    <details class="mt-2">
                                        <summary class="link-primary">Ver firma</summary>
                                        <img src="{{ $cita->firma }}" alt="Firma del paciente" class="img-fluid border rounded bg-white mt-2" style="max-height: 100px">
                                    </details>
                                @else
                                    <p class="text-muted mt-2 mb-0">Sin firma registrada</p>
                                @endif
                            </article>
                        @empty
                            <p class="small text-muted mb-0">Sin revisiones registradas</p>
                        @endforelse
                    </section>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
