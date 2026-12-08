@php
    $abierta = $tratamiento->estaAbierta();
    $saldo = $tratamiento->saldoInicial();
    $aplicado = $tratamiento->aplicado();
    $puedeFinalizar = $tratamiento->fecha_retenedores && $saldo?->isZero();
    $porcentaje = $saldo?->isZero() ? 100 : null;
    if ($saldo?->isPositive()) {
        $porcentaje = min(99, (int) round($aplicado->toFloat() * 100 / (float) $tratamiento->costo_inicial));
    }
@endphp

<div class="card mb-3 {{ $abierta ? 'border-2 shadow-sm' : 'border border-success' }}">
    <div class="card-body treatment-card-layout d-flex justify-content-between align-items-start gap-2">
        <div>
            <h3 class="h6 fw-semibold mb-2">
                {{ $tratamiento->is($paciente->ortodoncias->last()) ? 'Ortodoncia' : 'Retratamiento' }}
                #{{ $tratamiento->id }} · {{ ucfirst($tratamiento->tipo_brackets) }}
                @if (!$abierta)
                    <span class="badge bg-success ms-2">Finalizado</span>
                @endif
            </h3>
            <div class="small text-muted">
                <div><strong>Inicio:</strong> {{ $tratamiento->fecha_inicio->format('d/m/Y') }}</div>
                @if ($tratamiento->fecha_fin)
                    <div><strong>Fin:</strong> {{ $tratamiento->fecha_fin->format('d/m/Y') }}</div>
                @endif
                <h4 class="h6 mt-3 mb-1">Pago inicial de brackets</h4>
                @include('pacientes.partials.resumen-pagos', [
                    'costoTotal' => $tratamiento->costo_inicial,
                    'totalAplicado' => (string) $aplicado,
                    'pendiente' => $saldo === null ? null : (string) $saldo,
                    'porcentaje' => $abierta ? $porcentaje : null,
                ])
                <div class="mt-2"><strong>Cobrado en revisiones:</strong> ${{ number_format($tratamiento->citas_sum_pago ?? 0, 2) }}</div>
            </div>
            @if ($abierta && !$puedeFinalizar)
                <p class="small text-muted mt-3 mb-0" id="requisito-finalizar-ortodoncia-{{ $tratamiento->id }}">
                    Registra los retenedores y liquida el pago inicial para finalizar.
                </p>
            @endif
        </div>
        <div class="treatment-actions d-flex flex-column gap-2 text-end">
            <button type="button" class="btn btn-outline-secondary btn-sm"
                    data-bs-toggle="modal" data-bs-target="#seguimiento-ortodoncia-{{ $tratamiento->id }}">
                <i class="fa-solid fa-clock-rotate-left me-1" aria-hidden="true"></i> Seguimiento
            </button>
            @include('pacientes.imagenes.acceso', ['claveImagen' => 'ortodoncias', 'registroImagen' => $tratamiento])
            @include('pacientes.partials.menu-pdf-tratamiento', [
                'etiquetaPdf' => 'Ortodoncia PDF',
                'urlPdf' => route('ortodoncia.timeline.pdf', $tratamiento),
            ])
            @if ($abierta)
                <button type="button" class="btn btn-outline-success btn-sm"
                        data-bs-toggle="modal" data-bs-target="#finalizar-ortodoncia-{{ $tratamiento->id }}"
                        @disabled(!$puedeFinalizar)
                        @if (!$puedeFinalizar) aria-describedby="requisito-finalizar-ortodoncia-{{ $tratamiento->id }}" @endif>
                    <i class="fa-solid fa-check me-1" aria-hidden="true"></i> Finalizar
                </button>
            @endif
        </div>
    </div>
</div>

@if ($abierta && $puedeFinalizar)
    <div class="modal fade" id="finalizar-ortodoncia-{{ $tratamiento->id }}" tabindex="-1"
         aria-labelledby="titulo-finalizar-ortodoncia-{{ $tratamiento->id }}">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content record-form" method="POST" action="{{ route('ortodoncia.marcarPaso') }}">
                @csrf
                <input type="hidden" name="ortodoncia_id" value="{{ $tratamiento->id }}">
                <input type="hidden" name="campo" value="fecha_fin">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="titulo-finalizar-ortodoncia-{{ $tratamiento->id }}">Finalizar ortodoncia</h2>
                </div>
                <div class="modal-body">
                    <p class="mb-0">El pago inicial está liquidado. Al finalizar, podrás iniciar un retratamiento.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Confirmar cierre</button>
                </div>
            </form>
        </div>
    </div>
@endif
