@php
    $finalizado = $guarda->fecha_termino !== null;
    $saldo = $guarda->saldo();
    $abonado = $guarda->abonado();
    $puedeFinalizar = $guarda->entregadoYLiquidado();
    $porcentaje = $saldo->isZero() ? 100 : 0;
    if (!$saldo->isZero() && $guarda->costo_total > 0) {
        $porcentaje = min(99, (int) round($abonado->toFloat() * 100 / (float) $guarda->costo_total));
    }
@endphp

<div class="card mb-3 {{ $finalizado ? 'border border-success' : 'border-2 shadow-sm' }}">
    <div class="card-body treatment-card-layout d-flex justify-content-between align-items-start gap-2">
        <div>
            <h3 class="h6 fw-semibold mb-2">
                @if (!$finalizado)
                    <i class="fa-solid fa-circle-play me-1 text-success" aria-hidden="true"></i>
                @endif
                {{ $guarda->nombre_aparato }}
                @if ($finalizado)
                    <span class="badge bg-success ms-2">Finalizado</span>
                @endif
            </h3>

            <div class="small text-muted">
                @if ($guarda->arcada())
                    <div><strong>Arcada:</strong> {{ $guarda->arcada() }}</div>
                @endif
                <div><strong>Inicio:</strong> {{ $guarda->fecha_inicio->format('d/m/Y') }}</div>
                @if ($finalizado)
                    <div><strong>Fin:</strong> {{ $guarda->fecha_termino->format('d/m/Y') }}</div>
                @endif
                @include('pacientes.partials.resumen-pagos', [
                    'costoTotal' => $guarda->costo_total,
                    'totalAplicado' => (string) $abonado,
                    'pendiente' => (string) $saldo,
                    'porcentaje' => $finalizado ? null : $porcentaje,
                ])
            </div>

            @if ($guarda->observaciones)
                <p class="small text-muted mt-3 mb-0"><strong>Observaciones:</strong> {{ $guarda->observaciones }}</p>
            @endif
            @if (!$finalizado && !$puedeFinalizar)
                <p class="small text-muted mt-3 mb-0" id="requisito-finalizar-guarda-{{ $guarda->id }}">
                    Registra la entrega y liquida el saldo para finalizar.
                </p>
            @endif
        </div>

        <div class="treatment-actions d-flex flex-column gap-2 text-end">
            <button type="button" class="btn btn-outline-secondary btn-sm"
                    data-bs-toggle="modal" data-bs-target="#seguimiento-guarda-{{ $guarda->id }}">
                <i class="fa-solid fa-clock-rotate-left me-1" aria-hidden="true"></i> Seguimiento
            </button>
            @include('pacientes.imagenes.acceso', ['claveImagen' => 'guardas', 'registroImagen' => $guarda])
            @include('pacientes.partials.menu-pdf-tratamiento', [
                'etiquetaPdf' => 'PDF del aparato',
                'urlPdf' => route('guardas.pdf', $guarda),
            ])
            @unless ($finalizado)
                <button type="button" class="btn btn-outline-success btn-sm"
                        data-bs-toggle="modal" data-bs-target="#finalizar-guarda-{{ $guarda->id }}"
                        @disabled(!$puedeFinalizar)
                        @if (!$puedeFinalizar) aria-describedby="requisito-finalizar-guarda-{{ $guarda->id }}" @endif>
                    <i class="fa-solid fa-check me-1" aria-hidden="true"></i> Finalizar
                </button>
            @endunless
        </div>
    </div>
</div>

@if (!$finalizado && $puedeFinalizar)
    <div id="finalizar-guarda-{{ $guarda->id }}" class="modal fade" tabindex="-1"
         aria-labelledby="titulo-finalizar-guarda-{{ $guarda->id }}">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content record-form" method="POST" action="{{ route('guardas.finalizar', $guarda) }}">
                @csrf
                @method('PATCH')
                <div class="modal-header">
                    <h2 id="titulo-finalizar-guarda-{{ $guarda->id }}" class="modal-title fs-5">Finalizar aparato</h2>
                </div>
                <div class="modal-body">
                    <p class="mb-0">El aparato está entregado y liquidado. Las revisiones se pueden seguir registrando desde su historial.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Confirmar cierre</button>
                </div>
            </form>
        </div>
    </div>
@endif
