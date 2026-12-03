<div>
    <strong>Costo total:</strong>
    {{ $costoTotal === null ? 'Sin definir' : '$'.number_format($costoTotal, 2) }}
</div>

<div>
    <strong>Aplicado:</strong>
    ${{ number_format($totalAplicado, 2) }}
</div>

<div>
    <strong>Pendiente:</strong>
    {{ $pendiente === null ? 'Sin calcular' : '$'.number_format($pendiente, 2) }}
</div>

@if($porcentaje !== null)
    <div class="mt-2">
        <strong>Avance:</strong>
        {{ $porcentaje }} %
    </div>

    <div class="progress mt-2" style="height: 8px">
        <div class="progress-bar bg-success"
             role="progressbar" aria-label="Avance del pago"
             aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $porcentaje }}"
             style="width: {{ $porcentaje }}%">
        </div>
    </div>
@endif
